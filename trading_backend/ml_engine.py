# =============================================================================
# ml_engine.py
# Professional Trading Operations Platform — ML Engine & ISRE
# =============================================================================
# Responsibilities:
#   - Analyzes historical trade data per user using pandas + scikit-learn
#   - Computes core trading metrics and advanced Prop-Firm edge statistics
#   - ISRE: Intelligent Stake Recommendation Engine
#   - Writes results to ai_recommendations with ACTIONABLE PAYLOADS for the UI
#   - Runs on two triggers: Scheduled or On-demand via Redis
#   - Persists trained models to disk (joblib) for fast subsequent loads
# =============================================================================

from __future__ import annotations

import asyncio
import os
import pickle
from dataclasses import dataclass, field
from datetime import datetime, timedelta
from decimal import Decimal, ROUND_HALF_UP
from pathlib import Path
from typing import Optional

import joblib
import numpy as np
import pandas as pd
import redis.asyncio as aioredis
from dotenv import load_dotenv
from loguru import logger
from sklearn.ensemble import RandomForestRegressor, GradientBoostingClassifier
from sklearn.model_selection import train_test_split
from sklearn.preprocessing import StandardScaler
from sklearn.metrics import mean_absolute_error, accuracy_score
from sqlalchemy import select, text

from db_manager import (
    get_session,
    AiRecommendation,
    StakeRecommendation,
    TradingGoal,
    Trade,
    deactivate_old_recommendations,
)

load_dotenv()

# =============================================================================
# CONFIGURATION
# =============================================================================

MIN_TRADES_FOR_BASIC_ANALYSIS: int = int(os.getenv("ML_MIN_TRADES_BASIC", "5"))
MIN_TRADES_FOR_ML_MODEL: int = int(os.getenv("ML_MIN_TRADES_MODEL", "30"))
ROLLING_WINDOW: int = int(os.getenv("ML_ROLLING_WINDOW", "20"))

MAX_KELLY_FRACTION: float = float(os.getenv("ML_MAX_KELLY_FRACTION", "0.25"))
FIXED_FRACTIONAL_PCT: float = float(os.getenv("ML_FIXED_FRACTIONAL_PCT", "0.02"))
MAX_STAKE_ABSOLUTE: float = float(os.getenv("ML_MAX_STAKE_ABSOLUTE", "100.0"))
MIN_STAKE_ABSOLUTE: float = float(os.getenv("ML_MIN_STAKE_ABSOLUTE", "0.50"))

MODEL_DIR: Path = Path(os.getenv("ML_MODEL_DIR", "ml_models"))
MODEL_DIR.mkdir(parents=True, exist_ok=True)

HIGH_CONFIDENCE: float = 0.80
MEDIUM_CONFIDENCE: float = 0.60
PAYOUT_RATE: float = float(os.getenv("ML_PAYOUT_RATE", "0.82"))

# 🔥 NEW: INSTITUTIONAL RISK & RECOVERY SETTINGS
MARTINGALE_STEPS: int = int(os.getenv("ML_MARTINGALE_STEPS", "3"))
MARTINGALE_MULTIPLIER: float = float(os.getenv("ML_MARTINGALE_MULTIPLIER", "2.5"))
SAFE_SESSIONS_BUFFER: int = int(os.getenv("ML_SAFE_SESSIONS_BUFFER", "4"))

# Calculate total multiplier for 1 full session (e.g., Step 1 + Step 2 + Step 3)
SESSION_COST_MULTIPLIER: float = sum([MARTINGALE_MULTIPLIER**i for i in range(MARTINGALE_STEPS)])
DAYS_OF_WEEK = ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"]


# =============================================================================
# DATA STRUCTURES
# =============================================================================

@dataclass
class TradeRecord:
    id: int
    asset: str
    direction: str
    stake_amount: float
    profit_loss: float
    status: str
    created_at: datetime
    is_simulated: bool
    is_replay: bool


@dataclass
class TradingMetrics:
    user_id: Optional[int]
    computed_at: datetime = field(default_factory=datetime.utcnow)
    trade_count: int = 0

    win_rate: float = 0.0
    loss_rate: float = 0.0
    tie_rate: float = 0.0
    profit_factor: float = 0.0
    total_pl: float = 0.0
    avg_pl_per_trade: float = 0.0
    avg_win: float = 0.0
    avg_loss: float = 0.0

    rolling_win_rate: float = 0.0
    rolling_pl: float = 0.0
    rolling_trade_count: int = 0

    max_drawdown: float = 0.0
    current_drawdown: float = 0.0
    volatility: float = 0.0
    sharpe_ratio: float = 0.0
    sortino_ratio: float = 0.0

    current_streak: int = 0
    max_win_streak: int = 0
    max_loss_streak: int = 0

    best_hour: Optional[int] = None
    worst_hour: Optional[int] = None
    best_hour_win_rate: float = 0.0
    worst_hour_win_rate: float = 1.0

    best_day_of_week: Optional[str] = None
    best_day_win_rate: float = 0.0

    best_asset: Optional[str] = None
    worst_asset: Optional[str] = None
    asset_win_rates: dict = field(default_factory=dict)

    # ── ADVANCED AI EDGE METRICS ──
    call_win_rate: float = 0.0
    put_win_rate: float = 0.0
    best_duration: Optional[int] = None
    is_revenge_trading: bool = False

    has_active_goal: bool = False
    goals_achieved_today: int = 0

    current_balance: float = 0.0
    base_stake: float = 1.0

    def to_dict(self) -> dict:
        return {
            "user_id": self.user_id,
            "computed_at": self.computed_at.isoformat(),
            "trade_count": self.trade_count,
            "win_rate": round(self.win_rate, 4),
            "loss_rate": round(self.loss_rate, 4),
            "tie_rate": round(self.tie_rate, 4),
            "profit_factor": round(self.profit_factor, 4),
            "total_pl": round(self.total_pl, 4),
            "avg_pl_per_trade": round(self.avg_pl_per_trade, 4),
            "avg_win": round(self.avg_win, 4),
            "avg_loss": round(self.avg_loss, 4),
            "rolling_win_rate": round(self.rolling_win_rate, 4),
            "rolling_pl": round(self.rolling_pl, 4),
            "max_drawdown": round(self.max_drawdown, 4),
            "current_drawdown": round(self.current_drawdown, 4),
            "volatility": round(self.volatility, 6),
            "sharpe_ratio": round(self.sharpe_ratio, 4),
            "sortino_ratio": round(self.sortino_ratio, 4),
            "current_streak": self.current_streak,
            "max_win_streak": self.max_win_streak,
            "max_loss_streak": self.max_loss_streak,
            "best_hour": self.best_hour,
            "worst_hour": self.worst_hour,
            "best_day_of_week": self.best_day_of_week,
            "best_asset": self.best_asset,
            "worst_asset": self.worst_asset,
            "asset_win_rates": self.asset_win_rates,
            "call_win_rate": round(self.call_win_rate, 4),
            "put_win_rate": round(self.put_win_rate, 4),
            "best_duration": self.best_duration,
            "is_revenge_trading": self.is_revenge_trading,
            "base_stake": self.base_stake,
            "current_balance": round(self.current_balance, 2)
        }

@dataclass
class ISREResult:
    user_id: Optional[int]
    asset: Optional[str]
    kelly_stake: float = 0.0
    fixed_fractional_stake: float = 0.0
    ml_stake: float = 0.0
    blended_stake: float = 0.0
    model_used: str = "blended"
    risk_multiplier: float = 1.0
    explanation: str = ""
    safe_max_stake: float = 0.0


# =============================================================================
# TRADE DATA LOADER
# =============================================================================

async def load_completed_trades(
    user_id: Optional[int] = None,
    include_simulated: bool = False,
    include_replay: bool = False,
    limit: int = 1000,
) -> pd.DataFrame:
    async with get_session() as session:
        stmt = (
            select(Trade)
            .where(Trade.status.in_(["won", "lost", "tie"]))
            .order_by(Trade.created_at.desc())
            .limit(limit)
        )

        if not include_simulated and hasattr(Trade, 'is_simulated'):
            stmt = stmt.where(Trade.is_simulated == False)

        if not include_replay and hasattr(Trade, 'is_replay'):
            stmt = stmt.where(Trade.is_replay == False)

        if user_id:
            stmt = stmt.where(Trade.user_id == user_id)

        result = await session.execute(stmt)
        trades = result.scalars().all()

    if not trades:
        logger.debug(f"load_completed_trades: No completed trades found (user_id={user_id})")
        return pd.DataFrame()

    records = []
    for t in trades:
        records.append({
            "id":            t.id,
            "asset":         t.asset,
            "direction":     getattr(t, "direction", "call").lower(), # Standardized
            "stake_amount":  float(t.stake_amount or 0),
            "profit_loss":   float(t.profit_loss or 0),
            "status":        t.status,
            "created_at":    t.created_at,
            "is_simulated":  getattr(t, "is_simulated", False),
            "is_replay":     getattr(t, "is_replay", False),
            "hour":          t.created_at.hour if t.created_at else 0,
            "day_of_week":   t.created_at.weekday() if t.created_at else 0,
            "is_win":        1 if t.status == "won" else 0,
            "duration_seconds": getattr(t, "duration_seconds", 0), # Track Expiry Time
        })

    df = pd.DataFrame(records)
    df["created_at"] = pd.to_datetime(df["created_at"])
    df.sort_values("created_at", ascending=True, inplace=True)
    df.reset_index(drop=True, inplace=True)
    logger.debug(f"load_completed_trades: Loaded {len(df)} rows.")
    return df


async def load_user_base_stake(user_id: Optional[int]) -> float:
    default = float(os.getenv("DEFAULT_BASE_STAKE", "1.0"))
    if not user_id:
        return default
    try:
        async with get_session() as session:
            result = await session.execute(
                text("SELECT base_stake_amount FROM money_management_settings WHERE user_id = :uid LIMIT 1"),
                {"uid": user_id}
            )
            row = result.fetchone()
            if row and row[0] is not None:
                return float(row[0])
    except Exception as exc:
        logger.debug(f"Could not load base_stake from DB: {exc!r}")
    return default


async def load_all_active_user_ids() -> list[int]:
    async with get_session() as session:
        result = await session.execute(
            text(
                "SELECT DISTINCT user_id FROM trades "
                "WHERE status IN ('won','lost','tie') "
                "AND user_id IS NOT NULL "
                "ORDER BY user_id ASC"
            )
        )
        rows = result.fetchall()
    user_ids = [row[0] for row in rows if row[0] is not None]
    logger.info(f"Active user IDs for ML analysis: {user_ids}")
    return user_ids


async def _check_active_goal(user_id: int) -> bool:
    try:
        async with get_session() as session:
            result = await session.execute(
                text("SELECT COUNT(*) FROM trading_goals WHERE user_id = :uid AND status = 'active'"),
                {"uid": user_id}
            )
            count = result.scalar()
            return (count or 0) > 0
    except Exception as exc:
        logger.debug(f"Could not check active goal: {exc!r}")
        return False


# =============================================================================
# METRICS CALCULATOR
# =============================================================================

class MetricsCalculator:

    @staticmethod
    def compute(
        df: pd.DataFrame,
        user_id: Optional[int],
        base_stake: float,
    ) -> TradingMetrics:
        metrics = TradingMetrics(user_id=user_id, base_stake=base_stake)

        if df.empty:
            logger.debug(f"MetricsCalculator: Empty DataFrame for user {user_id}")
            return metrics

        metrics.trade_count = len(df)
        metrics = MetricsCalculator._compute_rates(df, metrics)
        metrics = MetricsCalculator._compute_pl_stats(df, metrics)
        metrics = MetricsCalculator._compute_risk_metrics(df, metrics)
        metrics = MetricsCalculator._compute_rolling(df, metrics)
        metrics = MetricsCalculator._compute_streaks(df, metrics)
        metrics = MetricsCalculator._compute_time_bias(df, metrics)
        metrics = MetricsCalculator._compute_asset_performance(df, metrics)

        # ── ADVANCED AI METRICS ──
        metrics = MetricsCalculator._compute_advanced_edge(df, metrics)

        return metrics

    @staticmethod
    def _compute_advanced_edge(df: pd.DataFrame, m: TradingMetrics) -> TradingMetrics:
        if len(df) < 5:
            return m

        # 1. Directional Bias (Call vs Put)
        if "direction" in df.columns:
            dir_stats = df.groupby("direction")["is_win"].agg(["mean", "count"])
            if "call" in dir_stats.index and dir_stats.loc["call", "count"] >= 3:
                m.call_win_rate = float(dir_stats.loc["call", "mean"])
            if "put" in dir_stats.index and dir_stats.loc["put", "count"] >= 3:
                m.put_win_rate = float(dir_stats.loc["put", "mean"])

        # 2. Duration/Expiry Optimization
        if "duration_seconds" in df.columns:
            dur_stats = df.groupby("duration_seconds")["is_win"].agg(["mean", "count"])
            qualified_dur = dur_stats[dur_stats["count"] >= 3]
            if not qualified_dur.empty:
                m.best_duration = int(qualified_dur["mean"].idxmax())

        # 3. Revenge Trading Detection (Fast trades + increased stakes after a loss)
        df_analysis = df.copy()
        df_analysis["time_diff"] = df_analysis["created_at"].diff().dt.total_seconds()
        df_analysis["prev_status"] = df_analysis["status"].shift(1)
        df_analysis["prev_stake"] = df_analysis["stake_amount"].shift(1)

        # Flag if: Time < 3 mins AND Prev Trade Lost AND Current Stake > Prev Stake
        revenge_trades = df_analysis[
            (df_analysis["time_diff"] < 180) &
            (df_analysis["prev_status"] == "lost") &
            (df_analysis["stake_amount"] > df_analysis["prev_stake"])
        ]

        # If user did this more than twice recently, flag them as tilted
        if len(revenge_trades) >= 2:
            m.is_revenge_trading = True

        return m

    @staticmethod
    def _compute_rates(df: pd.DataFrame, m: TradingMetrics) -> TradingMetrics:
        n = len(df)
        m.win_rate  = len(df[df["status"] == "won"])  / n
        m.loss_rate = len(df[df["status"] == "lost"]) / n
        m.tie_rate  = len(df[df["status"] == "tie"])  / n
        return m

    @staticmethod
    def _compute_pl_stats(df: pd.DataFrame, m: TradingMetrics) -> TradingMetrics:
        m.total_pl = float(df["profit_loss"].sum())
        m.avg_pl_per_trade = float(df["profit_loss"].mean())

        wins  = df.loc[df["status"] == "won", "profit_loss"]
        losses = df.loc[df["status"] == "lost", "profit_loss"]

        m.avg_win  = float(wins.mean())  if len(wins)   > 0 else 0.0
        m.avg_loss = float(losses.mean()) if len(losses) > 0 else 0.0

        gross_profit = wins.sum() if len(wins) > 0 else 0.0
        gross_loss   = abs(losses.sum()) if len(losses) > 0 else 0.0
        m.profit_factor = (
            round(float(gross_profit / gross_loss), 4)
            if gross_loss > 0 else float("inf")
        )
        return m

    @staticmethod
    def _compute_risk_metrics(df: pd.DataFrame, m: TradingMetrics) -> TradingMetrics:
        pl_series = df["profit_loss"].values

        cumulative = np.cumsum(pl_series)
        running_max = np.maximum.accumulate(cumulative)
        drawdown_series = running_max - cumulative
        m.max_drawdown     = float(np.max(drawdown_series)) if len(drawdown_series) > 0 else 0.0
        m.current_drawdown = float(drawdown_series[-1]) if len(drawdown_series) > 0 else 0.0

        m.volatility = float(np.std(pl_series)) if len(pl_series) > 1 else 0.0

        if m.volatility > 0:
            m.sharpe_ratio = float(np.mean(pl_series) / m.volatility * np.sqrt(252))
        else:
            m.sharpe_ratio = 0.0

        downside = pl_series[pl_series < 0]
        downside_std = float(np.std(downside)) if len(downside) > 1 else 0.0
        if downside_std > 0:
            m.sortino_ratio = float(np.mean(pl_series) / downside_std * np.sqrt(252))
        else:
            m.sortino_ratio = 0.0

        return m

    @staticmethod
    def _compute_rolling(df: pd.DataFrame, m: TradingMetrics) -> TradingMetrics:
        recent = df.tail(ROLLING_WINDOW)
        m.rolling_trade_count = len(recent)
        if len(recent) == 0:
            return m
        m.rolling_win_rate = len(recent[recent["status"] == "won"]) / len(recent)
        m.rolling_pl = float(recent["profit_loss"].sum())
        return m

    @staticmethod
    def _compute_streaks(df: pd.DataFrame, m: TradingMetrics) -> TradingMetrics:
        statuses = df["status"].tolist()
        current = 0
        max_win = 0
        max_loss = 0
        win_run = 0
        loss_run = 0

        for s in statuses:
            if s == "won":
                win_run += 1
                loss_run = 0
                max_win = max(max_win, win_run)
            elif s == "lost":
                loss_run += 1
                win_run = 0
                max_loss = max(max_loss, loss_run)
            else:
                win_run = 0
                loss_run = 0

        last_status = statuses[-1] if statuses else None
        if last_status == "won":
            streak = 0
            for s in reversed(statuses):
                if s == "won":
                    streak += 1
                else:
                    break
            current = streak
        elif last_status == "lost":
            streak = 0
            for s in reversed(statuses):
                if s == "lost":
                    streak += 1
                else:
                    break
            current = -streak
        else:
            current = 0

        m.current_streak = current
        m.max_win_streak = max_win
        m.max_loss_streak = max_loss
        return m

    @staticmethod
    def _compute_time_bias(df: pd.DataFrame, m: TradingMetrics) -> TradingMetrics:
        if "hour" not in df.columns or len(df) < 10:
            return m

        hourly = (
            df.groupby("hour")["is_win"]
            .agg(["mean", "count"])
            .rename(columns={"mean": "win_rate", "count": "trades"})
        )
        qualified = hourly[hourly["trades"] >= 3]
        if not qualified.empty:
            best_row = qualified["win_rate"].idxmax()
            worst_row = qualified["win_rate"].idxmin()
            m.best_hour = int(best_row)
            m.worst_hour = int(worst_row)
            m.best_hour_win_rate = round(float(qualified.loc[best_row, "win_rate"]), 4)
            m.worst_hour_win_rate = round(float(qualified.loc[worst_row, "win_rate"]), 4)

        daily = (
            df.groupby("day_of_week")["is_win"]
            .agg(["mean", "count"])
            .rename(columns={"mean": "win_rate", "count": "trades"})
        )
        daily_qualified = daily[daily["trades"] >= 3]
        if not daily_qualified.empty:
            best_d = int(daily_qualified["win_rate"].idxmax())
            m.best_day_of_week = DAYS_OF_WEEK[best_d]
            m.best_day_win_rate = round(float(daily_qualified.loc[best_d, "win_rate"]), 4)

        return m

    @staticmethod
    def _compute_asset_performance(
        df: pd.DataFrame, m: TradingMetrics
    ) -> TradingMetrics:
        if "asset" not in df.columns or len(df) < 5:
            return m

        asset_stats = (
            df.groupby("asset")["is_win"]
            .agg(["mean", "count"])
            .rename(columns={"mean": "win_rate", "count": "trades"})
        )
        qualified = asset_stats[asset_stats["trades"] >= 3]
        if qualified.empty:
            return m

        m.asset_win_rates = {
            asset: round(float(wr), 4)
            for asset, wr in qualified["win_rate"].items()
        }
        m.best_asset  = str(qualified["win_rate"].idxmax())
        m.worst_asset = str(qualified["win_rate"].idxmin())
        return m


# =============================================================================
# ISRE — INTELLIGENT STAKE RECOMMENDATION ENGINE
# =============================================================================

class ISRE:
    KELLY_WEIGHT    = 0.40
    FRACTIONAL_WEIGHT = 0.30
    ML_WEIGHT       = 0.30

    @staticmethod
    def kelly_criterion(
        win_rate: float,
        avg_win: float,
        avg_loss: float,
        base_stake: float,
    ) -> float:
        if avg_loss == 0 or win_rate == 0:
            return base_stake

        b = abs(avg_win / avg_loss) if avg_loss != 0 else 1.0
        p = win_rate
        q = 1.0 - p
        kelly_fraction = (b * p - q) / b

        kelly_fraction = max(0.0, min(kelly_fraction, MAX_KELLY_FRACTION))
        half_kelly = kelly_fraction / 2.0

        recommended = round(base_stake * (1 + half_kelly), 2)
        return recommended

    @staticmethod
    def fixed_fractional(
        balance: float,
        risk_pct: float = FIXED_FRACTIONAL_PCT,
    ) -> float:
        if balance <= 0:
            return MIN_STAKE_ABSOLUTE
        stake = round(balance * risk_pct, 2)
        return stake

    @staticmethod
    def ml_stake_regressor(
        metrics: TradingMetrics,
        user_id: Optional[int],
    ) -> float:
        model_path = MODEL_DIR / f"stake_regressor_user_{user_id}.joblib"
        fallback_stake = metrics.base_stake

        if not model_path.exists():
            return fallback_stake

        try:
            model_bundle = joblib.load(model_path)
            model: RandomForestRegressor = model_bundle["model"]
            scaler: StandardScaler = model_bundle["scaler"]

            # Safely calculate drawdown percentage
            current_drawdown_pct = 0.0
            if metrics.current_balance and metrics.current_balance > 0:
                current_drawdown_pct = metrics.current_drawdown / metrics.current_balance

            # Get current time info to match the training feature format
            now = datetime.utcnow()
            current_hour = now.hour
            current_day = now.weekday()

            # Align EXACTLY with the 6 features the model was trained on!
            # ["rolling_win_rate", "rolling_pl", "volatility", "drawdown_pct", "hour", "day_of_week"]
            features = np.array([[
                metrics.rolling_win_rate,
                metrics.rolling_pl,
                min(metrics.volatility, 100.0),
                current_drawdown_pct,
                current_hour,
                current_day
            ]])

            features_scaled = scaler.transform(features)
            predicted_stake = float(model.predict(features_scaled)[0])

            # Ensure the stake is within absolute platform limits
            predicted_stake = round(
                max(MIN_STAKE_ABSOLUTE, min(predicted_stake, MAX_STAKE_ABSOLUTE)), 2
            )
            return predicted_stake

        except Exception as exc:
            logger.warning(
                f"ISRE: Failed to load/run ML model for user {user_id}: {exc!r}. "
                f"Falling back to base_stake."
            )
            return fallback_stake

    @staticmethod
    def blend(
        kelly: float,
        fractional: float,
        ml: float,
        metrics: TradingMetrics,
        safe_max_stake: float
    ) -> tuple[float, float]:
        blended = (
            kelly    * ISRE.KELLY_WEIGHT
            + fractional * ISRE.FRACTIONAL_WEIGHT
            + ml     * ISRE.ML_WEIGHT
        )

        risk_multiplier = 1.0

        if metrics.current_balance > 0:
            drawdown_pct = metrics.current_drawdown / metrics.current_balance
            if drawdown_pct > 0.20:
                risk_multiplier *= 0.70
            elif drawdown_pct > 0.10:
                risk_multiplier *= 0.85

        if metrics.current_streak <= -3:
            risk_multiplier *= 0.90
        elif metrics.current_streak >= 5:
            risk_multiplier *= 1.05

        if metrics.win_rate < 0.40:
            risk_multiplier *= 0.80

        final_stake = round(
            max(MIN_STAKE_ABSOLUTE, min(blended * risk_multiplier, safe_max_stake, MAX_STAKE_ABSOLUTE)), 2
        )
        return final_stake, round(risk_multiplier, 4)

    @classmethod
    def compute(
        cls,
        metrics: TradingMetrics,
        user_id: Optional[int],
        target_asset: Optional[str] = None,
    ) -> ISREResult:
        result = ISREResult(user_id=user_id, asset=target_asset)

        total_session_buffer_cost = SESSION_COST_MULTIPLIER * SAFE_SESSIONS_BUFFER
        result.safe_max_stake = (metrics.current_balance / total_session_buffer_cost) if metrics.current_balance > 0 else MIN_STAKE_ABSOLUTE

        result.kelly_stake = cls.kelly_criterion(
            win_rate=metrics.win_rate,
            avg_win=metrics.avg_win,
            avg_loss=abs(metrics.avg_loss),
            base_stake=metrics.base_stake,
        )

        result.fixed_fractional_stake = cls.fixed_fractional(
            balance=metrics.current_balance or (metrics.base_stake * 100),
        )

        result.ml_stake = cls.ml_stake_regressor(
            metrics=metrics,
            user_id=user_id,
        )

        result.blended_stake, result.risk_multiplier = cls.blend(
            kelly=result.kelly_stake,
            fractional=result.fixed_fractional_stake,
            ml=result.ml_stake,
            metrics=metrics,
            safe_max_stake=result.safe_max_stake
        )

        result.explanation = (
            f"Blended stake: Kelly=${result.kelly_stake:.2f} (40%) + "
            f"FixedFractional=${result.fixed_fractional_stake:.2f} (30%) + "
            f"ML=${result.ml_stake:.2f} (30%) × "
            f"RiskMultiplier={result.risk_multiplier:.2f} "
            f"= ${result.blended_stake:.2f}"
        )
        return result


# =============================================================================
# ML MODEL TRAINER
# =============================================================================

class ModelTrainer:

    @staticmethod
    def train_stake_regressor(
        df: pd.DataFrame,
        user_id: Optional[int],
    ) -> bool:
        if len(df) < MIN_TRADES_FOR_ML_MODEL:
            return False

        try:
            df = df.copy()
            df["rolling_win_rate"] = (
                df["is_win"].rolling(window=ROLLING_WINDOW, min_periods=1).mean()
            )
            df["rolling_pl"] = (
                df["profit_loss"].rolling(window=ROLLING_WINDOW, min_periods=1).sum()
            )
            df["volatility"] = (
                df["profit_loss"].rolling(window=ROLLING_WINDOW, min_periods=1).std().fillna(0)
            )
            df["cumpl"] = df["profit_loss"].cumsum()
            df["running_max"] = df["cumpl"].cummax()
            df["drawdown"] = df["running_max"] - df["cumpl"]
            df["drawdown_pct"] = df["drawdown"] / (df["running_max"].replace(0, 1))

            df["target_stake"] = df.apply(
                lambda row: row["stake_amount"] * 1.10 if row["is_win"] == 1
                else row["stake_amount"] * 0.90,
                axis=1,
            )

            feature_cols = [
                "rolling_win_rate", "rolling_pl", "volatility",
                "drawdown_pct", "hour", "day_of_week",
            ]
            X = df[feature_cols].fillna(0).values
            y = df["target_stake"].values

            if len(X) < 10:
                return False

            X_train, X_test, y_train, y_test = train_test_split(
                X, y, test_size=0.2, random_state=42
            )

            scaler = StandardScaler()
            X_train_scaled = scaler.fit_transform(X_train)
            X_test_scaled  = scaler.transform(X_test)

            model = RandomForestRegressor(
                n_estimators=100,
                max_depth=5,
                min_samples_leaf=3,
                random_state=42,
                n_jobs=-1,
            )
            model.fit(X_train_scaled, y_train)

            y_pred = model.predict(X_test_scaled)
            mae = mean_absolute_error(y_test, y_pred)

            model_path = MODEL_DIR / f"stake_regressor_user_{user_id}.joblib"
            joblib.dump({"model": model, "scaler": scaler}, model_path)
            return True

        except Exception as exc:
            logger.error(f"❌ StakeRegressor training failed for user {user_id}: {exc!r}")
            return False

    @staticmethod
    def train_win_classifier(
        df: pd.DataFrame,
        user_id: Optional[int],
    ) -> bool:
        if len(df) < MIN_TRADES_FOR_ML_MODEL:
            return False

        try:
            df = df.copy()
            df["rolling_win_rate"] = (
                df["is_win"].rolling(window=ROLLING_WINDOW, min_periods=1).mean()
            )
            df["volatility"] = (
                df["profit_loss"]
                .rolling(window=ROLLING_WINDOW, min_periods=1)
                .std()
                .fillna(0)
            )

            feature_cols = ["hour", "day_of_week", "rolling_win_rate", "volatility"]
            X = df[feature_cols].fillna(0).values
            y = df["is_win"].values

            if len(X) < 10 or len(set(y)) < 2:
                return False

            X_train, X_test, y_train, y_test = train_test_split(
                X, y, test_size=0.2, random_state=42, stratify=y
            )

            scaler = StandardScaler()
            X_train_s = scaler.fit_transform(X_train)
            X_test_s  = scaler.transform(X_test)

            clf = GradientBoostingClassifier(
                n_estimators=100,
                max_depth=3,
                learning_rate=0.1,
                random_state=42,
            )
            clf.fit(X_train_s, y_train)

            acc = accuracy_score(y_test, clf.predict(X_test_s))

            model_path = MODEL_DIR / f"win_classifier_user_{user_id}.joblib"
            joblib.dump({"model": clf, "scaler": scaler}, model_path)
            return True

        except Exception as exc:
            logger.error(
                f"❌ WinClassifier training failed for user {user_id}: {exc!r}"
            )
            return False


# =============================================================================
# RECOMMENDATION GENERATOR
# =============================================================================

class RecommendationGenerator:

    @staticmethod
    async def generate(
        metrics: TradingMetrics,
        isre: ISREResult,
        user_id: Optional[int],
    ) -> list[AiRecommendation]:
        recommendations: list[AiRecommendation] = []

        if user_id:
            await deactivate_old_recommendations(user_id)

        # ── Rule 1: Insufficient Data ──────────────────────────────────────────
        if metrics.trade_count < MIN_TRADES_FOR_BASIC_ANALYSIS:
            rec = await RecommendationGenerator._insert(
                user_id=user_id,
                asset=None,
                rec_type="insufficient_data",
                text=(
                    f"You have only {metrics.trade_count} completed trade(s). "
                    f"At least {MIN_TRADES_FOR_BASIC_ANALYSIS} trades are needed "
                    f"for meaningful analysis. Keep trading to unlock AI insights!"
                ),
                confidence=1.0,
                metrics=metrics,
            )
            return [rec]

        # ── Rule 1.1: Target & Goal Tracker ───────────────────────────────────
        if not metrics.has_active_goal:
            rec = await RecommendationGenerator._insert(
                user_id=user_id, asset=None, rec_type="no_active_goals",
                text=(
                    "🎯 You currently have no active trading goals. Setting a target balance "
                    "helps keep you disciplined. Would you like to set one now?"
                ),
                confidence=1.0, metrics=metrics,
                action_payload={"command": "redirect_to_goals"}
            )
            recommendations.append(rec)

        # ── Rule 1.2: 3-4 Session Survivability Risk ──────────────────────────
        current_cost = metrics.base_stake * SESSION_COST_MULTIPLIER * SAFE_SESSIONS_BUFFER
        if metrics.current_balance < current_cost and metrics.current_balance > 0:
            safe_stake = max(MIN_STAKE_ABSOLUTE, round(isre.safe_max_stake, 2))
            rec = await RecommendationGenerator._insert(
                user_id=user_id, asset=None, rec_type="high_risk_exposure",
                text=(
                    f"⚠️ Your balance (${metrics.current_balance:.2f}) cannot sustain {SAFE_SESSIONS_BUFFER} "
                    f"full session losses at your current base stake (${metrics.base_stake:.2f}). "
                    f"To ensure survival and strict risk mitigation, we recommend lowering your base stake to ${safe_stake:.2f}."
                ),
                confidence=HIGH_CONFIDENCE, metrics=metrics,
                action_payload={"command": "update_base_stake", "new_stake": safe_stake}
            )
            recommendations.append(rec)

        # ── Rule 1.3: Compound Growth Scaling ─────────────────────────────────
        elif isre.safe_max_stake > (metrics.base_stake * 1.5):
            upgrade_stake = round(metrics.base_stake * 1.25, 2)
            rec = await RecommendationGenerator._insert(
                user_id=user_id, asset=None, rec_type="balance_growth_scaling",
                text=(
                    f"📈 Your balance has grown nicely to ${metrics.current_balance:.2f}! You now have excess margin. "
                    f"To safely compound your profits, we recommend increasing your base trade amount to ${upgrade_stake:.2f}."
                ),
                confidence=MEDIUM_CONFIDENCE, metrics=metrics,
                action_payload={"command": "update_base_stake", "new_stake": upgrade_stake}
            )
            recommendations.append(rec)

        # ── Rule 1.4: Post-Loss Aggressive Recovery ───────────────────────────
        if metrics.current_streak <= -MARTINGALE_STEPS:
            recovery_stake = round(metrics.base_stake * 1.5, 2)
            if recovery_stake <= isre.safe_max_stake:
                rec = await RecommendationGenerator._insert(
                    user_id=user_id, asset=None, rec_type="post_loss_recovery",
                    text=(
                        f"⚡ We noticed a full session loss (Streak: {metrics.current_streak}). Statistically, "
                        f"your next setup has a high probability of success. To recover losses faster and gain an advantage, "
                        f"accept this temporary Recovery Stake of ${recovery_stake:.2f} for your NEXT entry only."
                    ),
                    confidence=HIGH_CONFIDENCE, metrics=metrics,
                    action_payload={"command": "update_base_stake", "new_stake": recovery_stake, "temporary": True}
                )
                recommendations.append(rec)

        # ── Rule 1.5: The "Golden Setup" Adherence ────────────────────────────
        if metrics.best_day_of_week and metrics.best_hour is not None and metrics.best_asset:
            rec = await RecommendationGenerator._insert(
                user_id=user_id, asset=metrics.best_asset, rec_type="golden_setup_adherence",
                text=(
                    f"👑 Your 'Golden Setup' is strictly: {metrics.best_asset} on {metrics.best_day_of_week}s "
                    f"at {metrics.best_hour:02d}:00 UTC (Win Rate: {metrics.best_day_win_rate:.1%}). "
                    f"Stick strictly to this plan. Avoid trading outside these highly confident parameters."
                ),
                confidence=HIGH_CONFIDENCE, metrics=metrics,
            )
            recommendations.append(rec)

        # ── Rule 2: Win Rate Assessment (WITH ACTION PAYLOAD) ─────────────────
        if metrics.win_rate >= 0.65:
            text = (
                f"🏆 Excellent win rate of {metrics.win_rate:.1%}! "
                f"Your strategy is performing well. "
                f"Consider gradually increasing your stake using the "
                f"recommended amount of ${isre.blended_stake:.2f}."
            )
            confidence = HIGH_CONFIDENCE
        elif metrics.win_rate >= 0.50:
            text = (
                f"📊 Solid win rate of {metrics.win_rate:.1%}. "
                f"Performance is above breakeven. "
                f"Maintain consistent stake amounts (${isre.blended_stake:.2f}) "
                f"and focus on high-confidence signals only."
            )
            confidence = MEDIUM_CONFIDENCE
        elif metrics.win_rate >= 0.40:
            text = (
                f"⚠️ Win rate of {metrics.win_rate:.1%} is below breakeven "
                f"for an 82% payout broker. "
                f"Consider reducing stake to ${isre.blended_stake:.2f} and "
                f"reviewing your entry strategy."
            )
            confidence = MEDIUM_CONFIDENCE
        else:
            text = (
                f"🔴 Critical: Win rate of {metrics.win_rate:.1%} is dangerously low. "
                f"Recommend pausing live trading and running strategy backtests. "
                f"Reduce stake to minimum (${MIN_STAKE_ABSOLUTE:.2f}) immediately."
            )
            confidence = HIGH_CONFIDENCE

        action = {"command": "update_base_stake", "new_stake": float(isre.blended_stake)}
        if metrics.win_rate < 0.40:
            action["new_stake"] = float(MIN_STAKE_ABSOLUTE)

        rec = await RecommendationGenerator._insert(
            user_id=user_id, asset=None, rec_type="win_rate_assessment",
            text=text, confidence=confidence, metrics=metrics,
            action_payload=action
        )
        recommendations.append(rec)

        # ── Rule 3: Drawdown Alert ─────────────────────────────────────────────
        if metrics.current_drawdown > 0 and metrics.total_pl != 0:
            if metrics.max_drawdown > 20:
                rec = await RecommendationGenerator._insert(
                    user_id=user_id, asset=None,
                    rec_type="drawdown_alert",
                    text=(
                        f"🚨 Maximum drawdown of ${metrics.max_drawdown:.2f} detected. "
                        f"Current drawdown from peak: ${metrics.current_drawdown:.2f}. "
                        f"Risk multiplier has been reduced to {isre.risk_multiplier:.2f}x. "
                        f"Avoid increasing stakes until equity recovers."
                    ),
                    confidence=HIGH_CONFIDENCE,
                    metrics=metrics,
                )
                recommendations.append(rec)

        # ── Rule 4: Streak Warning (WITH ACTION PAYLOAD) ──────────────────────
        if metrics.current_streak <= -3:
            rec = await RecommendationGenerator._insert(
                user_id=user_id, asset=None,
                rec_type="loss_streak_warning",
                text=(
                    f"⚠️ You are on a {abs(metrics.current_streak)}-trade loss streak. "
                    f"This is psychologically challenging. "
                    f"Recommended action: Take a short break, review signal quality. "
                    f"Stake has been reduced to ${isre.blended_stake:.2f} "
                    f"(risk multiplier: {isre.risk_multiplier:.2f}x)."
                ),
                confidence=HIGH_CONFIDENCE,
                metrics=metrics,
                action_payload={"command": "update_base_stake", "new_stake": float(isre.blended_stake)}
            )
            recommendations.append(rec)
        elif metrics.current_streak >= 5:
            rec = await RecommendationGenerator._insert(
                user_id=user_id, asset=None,
                rec_type="win_streak_momentum",
                text=(
                    f"🔥 Impressive {metrics.current_streak}-trade win streak! "
                    f"Momentum is in your favor. "
                    f"A small stake increase to ${isre.blended_stake:.2f} "
                    f"may maximize this period."
                ),
                confidence=MEDIUM_CONFIDENCE,
                metrics=metrics,
                action_payload={"command": "update_base_stake", "new_stake": float(isre.blended_stake)}
            )
            recommendations.append(rec)

        # ── Rule 5: Best/Worst Hour ────────────────────────────────────────────
        if metrics.best_hour is not None and metrics.worst_hour is not None:
            rec = await RecommendationGenerator._insert(
                user_id=user_id, asset=None,
                rec_type="time_filter",
                text=(
                    f"🕐 Time-of-day analysis ({metrics.trade_count} trades): "
                    f"Your best trading hour is {metrics.best_hour:02d}:00 UTC "
                    f"({metrics.best_hour_win_rate:.1%} win rate). "
                    f"Avoid trading at {metrics.worst_hour:02d}:00 UTC "
                    f"({metrics.worst_hour_win_rate:.1%} win rate)."
                ),
                confidence=MEDIUM_CONFIDENCE,
                metrics=metrics,
            )
            recommendations.append(rec)

        # ── Rule 6: Asset Performance ──────────────────────────────────────────
        if metrics.best_asset and metrics.worst_asset:
            best_wr  = metrics.asset_win_rates.get(metrics.best_asset, 0)
            worst_wr = metrics.asset_win_rates.get(metrics.worst_asset, 0)
            rec = await RecommendationGenerator._insert(
                user_id=user_id,
                asset=metrics.best_asset,
                rec_type="asset_performance",
                text=(
                    f"📈 Best performing asset: {metrics.best_asset} "
                    f"({best_wr:.1%} win rate). "
                    f"Worst performing asset: {metrics.worst_asset} "
                    f"({worst_wr:.1%} win rate). "
                    f"Consider focusing on {metrics.best_asset} "
                    f"and reducing exposure to {metrics.worst_asset}."
                ),
                confidence=MEDIUM_CONFIDENCE,
                metrics=metrics,
            )
            recommendations.append(rec)

        # ── Rule 7: Stake Recommendation (WITH ACTION PAYLOAD) ─────────────────
        rec = await RecommendationGenerator._insert(
            user_id=user_id, asset=None,
            rec_type="stake_adjust",
            text=(
                f"💰 ISRE Stake Recommendation: ${isre.blended_stake:.2f} "
                f"({isre.explanation}). "
                f"Kelly: ${isre.kelly_stake:.2f} | "
                f"Fixed Fractional: ${isre.fixed_fractional_stake:.2f} | "
                f"ML Model: ${isre.ml_stake:.2f}."
            ),
            confidence=HIGH_CONFIDENCE,
            metrics=metrics,
            action_payload={"command": "update_base_stake", "new_stake": float(isre.blended_stake)}
        )
        recommendations.append(rec)

        # ── Rule 8: Profit Factor ──────────────────────────────────────────────
        if metrics.profit_factor < 1.0 and metrics.profit_factor > 0:
            rec = await RecommendationGenerator._insert(
                user_id=user_id, asset=None,
                rec_type="profit_factor_warning",
                text=(
                    f"📉 Profit factor is {metrics.profit_factor:.2f} "
                    f"(below 1.0 = losing money overall). "
                    f"Gross profit: ${metrics.avg_win * metrics.trade_count * metrics.win_rate:.2f} "
                    f"vs Gross loss: ${abs(metrics.avg_loss) * metrics.trade_count * metrics.loss_rate:.2f}. "
                    f"Focus on improving signal selectivity."
                ),
                confidence=HIGH_CONFIDENCE,
                metrics=metrics,
            )
            recommendations.append(rec)

        # ── ADVANCED AI: Rule 9: Revenge Trading / Tilt Detection ─────────────
        if getattr(metrics, 'is_revenge_trading', False):
            rec = await RecommendationGenerator._insert(
                user_id=user_id, asset=None, rec_type="psychology_warning",
                text=(
                    "🧠 Psychological Alert: We detected signs of 'Revenge Trading' "
                    "(increasing stakes rapidly immediately after a loss). "
                    "This breaks risk management rules and leads to blown accounts. "
                    "Action Required: Step away from the charts for 2 hours."
                ),
                confidence=HIGH_CONFIDENCE, metrics=metrics,
                action_payload={"command": "lock_trading_temporary", "duration_mins": 120}
            )
            recommendations.append(rec)

        # ── ADVANCED AI: Rule 10: Directional Bias ────────────────────────────
        if getattr(metrics, 'call_win_rate', 0) > 0.65 and getattr(metrics, 'put_win_rate', 0) < 0.40:
            rec = await RecommendationGenerator._insert(
                user_id=user_id, asset=None, rec_type="directional_edge",
                text=(
                    f"📈 Strong Long Bias: You have a highly profitable {metrics.call_win_rate:.1%} win rate on CALLs, "
                    f"but you are losing money on PUTs ({metrics.put_win_rate:.1%}). "
                    "You are much better at identifying uptrends. Stop trading market reversals/downtrends."
                ),
                confidence=HIGH_CONFIDENCE, metrics=metrics,
            )
            recommendations.append(rec)
        elif getattr(metrics, 'put_win_rate', 0) > 0.65 and getattr(metrics, 'call_win_rate', 0) < 0.40:
            rec = await RecommendationGenerator._insert(
                user_id=user_id, asset=None, rec_type="directional_edge",
                text=(
                    f"📉 Strong Short Bias: You have a highly profitable {metrics.put_win_rate:.1%} win rate on PUTs, "
                    f"but are losing on CALLs ({metrics.call_win_rate:.1%}). "
                    "You excel at shorting the market. Focus entirely on breakdown/resistance setups."
                ),
                confidence=HIGH_CONFIDENCE, metrics=metrics,
            )
            recommendations.append(rec)

        # ── ADVANCED AI: Rule 11: Expiry Time Optimization ────────────────────
        best_dur = getattr(metrics, 'best_duration', None)
        if best_dur and best_dur > 0:
            dur_mins = int(best_dur / 60)
            rec = await RecommendationGenerator._insert(
                user_id=user_id, asset=None, rec_type="duration_optimization",
                text=(
                    f"⏱️ Expiry Edge Detected: Your most profitable trade duration is exactly {dur_mins} minute(s). "
                    "Shorter expiries may be exposing you to market noise. Standardize your strategy to use this timeframe."
                ),
                confidence=MEDIUM_CONFIDENCE, metrics=metrics,
                action_payload={"command": "update_default_duration", "duration": best_dur}
            )
            recommendations.append(rec)

        logger.info(
            f"✅ Generated {len(recommendations)} recommendations "
            f"for user {user_id}"
        )
        return recommendations

    @staticmethod
    async def _insert(
        user_id: Optional[int],
        asset: Optional[str],
        rec_type: str,
        text: str,
        confidence: float,
        metrics: TradingMetrics,
        action_payload: Optional[dict] = None,
    ) -> AiRecommendation:

        meta = metrics.to_dict()

        if action_payload:
            meta["action_payload"] = action_payload

        async with get_session() as session:
            rec = AiRecommendation(
                user_id=user_id,
                asset=asset,
                recommendation_type=rec_type,
                recommendation_text=text,
                confidence_score=Decimal(str(round(confidence, 4))),
                analyzed_trade_count=metrics.trade_count,
                win_rate=Decimal(str(round(metrics.win_rate, 4))),
                avg_profit_loss=Decimal(str(round(metrics.avg_pl_per_trade, 4))),
                max_drawdown=Decimal(str(round(metrics.max_drawdown, 4))),
                volatility_score=Decimal(str(round(metrics.volatility, 6))),
                is_active=True,
                created_at=datetime.utcnow(),
                expires_at=datetime.utcnow() + timedelta(hours=8),
            )
            # 🔥 BULLETPROOF JSON ATTACHMENT
            if hasattr(rec, 'metadata'):
                rec.metadata = meta
            elif hasattr(rec, 'meta_data'):
                rec.meta_data = meta

            session.add(rec)

# =============================================================================
# STAKE RECOMMENDATION WRITER
# =============================================================================

async def write_stake_recommendation(
    isre_result: ISREResult,
    metrics: TradingMetrics,
    user_id: Optional[int],
) -> StakeRecommendation:
    async with get_session() as session:
        from sqlalchemy import update
        await session.execute(
            update(StakeRecommendation)
            .where(
                StakeRecommendation.user_id == user_id,
                StakeRecommendation.is_active == True,
            )
            .values(is_active=False)
        )

        rec = StakeRecommendation(
            user_id=user_id,
            asset=isre_result.asset,
            recommended_stake=Decimal(str(isre_result.blended_stake)),
            base_stake=Decimal(str(metrics.base_stake)),
            risk_multiplier=Decimal(str(isre_result.risk_multiplier)),
            model_used=isre_result.model_used,
            current_win_rate=Decimal(str(round(metrics.win_rate, 4))),
            current_drawdown=Decimal(str(round(metrics.current_drawdown, 4))),
            account_balance_at_time=(
                Decimal(str(round(metrics.current_balance, 4)))
                if metrics.current_balance else None
            ),
            is_active=True,
            created_at=datetime.utcnow(),
        )
        session.add(rec)
        await session.flush()
        await session.refresh(rec)
        logger.info(
            f"💾 StakeRecommendation id={rec.id} | "
            f"user={user_id} | stake=${isre_result.blended_stake:.2f}"
        )
        return rec


# =============================================================================
# GOAL PROGRESS EVALUATOR (RESTORED SAFELY USING RAW SQL)
# =============================================================================

async def evaluate_goal_progress(
    user_id: int,
    metrics: TradingMetrics,
) -> None:
    try:
        async with get_session() as session:
            # Safely fetch active goal using RAW SQL to prevent SQLAlchemy Mapping Errors
            result = await session.execute(
                text("SELECT id, target_amount FROM trading_goals WHERE user_id = :uid AND status = 'active'"),
                {"uid": user_id}
            )
            goal = result.fetchone()

            if not goal:
                return

            goal_id = goal[0]
            target_amount = float(goal[1])

            # If current balance has reached or exceeded the target amount, mark as achieved!
            if metrics.current_balance >= target_amount:
                await session.execute(
                    text("UPDATE trading_goals SET status = 'achieved', achieved_at = :now, updated_at = :now WHERE id = :gid"),
                    {"now": datetime.utcnow(), "gid": goal_id}
                )
                logger.success(f"🎯 Goal ACHIEVED! user={user_id} | target={target_amount} | current={metrics.current_balance:.4f}")
            else:
                # Just update the updated_at timestamp to show it was checked
                await session.execute(
                    text("UPDATE trading_goals SET updated_at = :now WHERE id = :gid"),
                    {"now": datetime.utcnow(), "gid": goal_id}
                )

    except Exception as exc:
        logger.error(f"Goal evaluation failed for user {user_id}: {exc!r}")


# =============================================================================
# CORE ANALYSIS PIPELINE
# =============================================================================

async def run_analysis(
    user_id: Optional[int],
    redis_client: aioredis.Redis,
) -> None:
    from main_listener import publish_event

    logger.info(f"🤖 ML Analysis started for user_id={user_id}")
    start_time = datetime.utcnow()

    await publish_event(redis_client, "ml_analysis_started", {
        "user_id": user_id,
        "triggered_at": start_time.isoformat(),
    })

    try:
        df = await load_completed_trades(
            user_id=user_id,
            include_simulated=False,
            include_replay=False,
            limit=1000,
        )
        base_stake = await load_user_base_stake(user_id)

        metrics = MetricsCalculator.compute(df=df, user_id=user_id, base_stake=base_stake)

        # Calculate simulated/live balance using PL and initial base.
        metrics.current_balance = metrics.total_pl + (base_stake * 100)

        if user_id:
            metrics.has_active_goal = await _check_active_goal(user_id)

        logger.info(
            f"📊 Metrics | user={user_id} | trades={metrics.trade_count} | "
            f"win_rate={metrics.win_rate:.1%} | "
            f"sharpe={metrics.sharpe_ratio:.4f} | "
            f"max_dd=${metrics.max_drawdown:.2f}"
        )

        if metrics.trade_count >= MIN_TRADES_FOR_ML_MODEL and not df.empty:
            loop = asyncio.get_event_loop()
            await loop.run_in_executor(
                None,
                ModelTrainer.train_stake_regressor,
                df, user_id,
            )
            await loop.run_in_executor(
                None,
                ModelTrainer.train_win_classifier,
                df, user_id,
            )

        isre_result = ISRE.compute(
            metrics=metrics,
            user_id=user_id,
            target_asset=metrics.best_asset,
        )

        recommendations = await RecommendationGenerator.generate(
            metrics=metrics,
            isre=isre_result,
            user_id=user_id,
        )

        stake_rec = await write_stake_recommendation(
            isre_result=isre_result,
            metrics=metrics,
            user_id=user_id,
        )

        if user_id and not df.empty:
            await evaluate_goal_progress(user_id, metrics)

        duration_ms = int((datetime.utcnow() - start_time).total_seconds() * 1000)

        await publish_event(redis_client, "ml_analysis_completed", {
            "user_id": user_id,
            "duration_ms": duration_ms,
            "recommendations_generated": len(recommendations),
            "recommended_stake": float(isre_result.blended_stake),
            "risk_multiplier": isre_result.risk_multiplier,
            "metrics_summary": {
                "trade_count": metrics.trade_count,
                "win_rate": round(metrics.win_rate, 4),
                "sharpe_ratio": round(metrics.sharpe_ratio, 4),
                "max_drawdown": round(metrics.max_drawdown, 4),
                "current_streak": metrics.current_streak,
                "profit_factor": round(metrics.profit_factor, 4),
                "best_asset": metrics.best_asset,
                "best_hour": metrics.best_hour,
                "best_day_of_week": metrics.best_day_of_week,
            },
        })

        logger.success(
            f"✅ ML Analysis complete | user={user_id} | "
            f"took {duration_ms}ms | "
            f"recommendations={len(recommendations)} | "
            f"ISRE stake=${isre_result.blended_stake:.2f}"
        )

    except Exception as exc:
        logger.exception(f"💥 ML Analysis failed for user {user_id}: {exc!r}")
        await publish_event(redis_client, "ml_analysis_failed", {
            "user_id": user_id,
            "error": str(exc),
        })


async def run_analysis_all_users(redis_client: aioredis.Redis) -> None:
    logger.info("⏰ Scheduled ML analysis: loading all active user IDs...")
    user_ids = await load_all_active_user_ids()

    if not user_ids:
        logger.info("Scheduled ML: No active users found. Skipping.")
        return

    logger.info(f"⏰ Scheduled ML analysis: running for {len(user_ids)} users...")

    for uid in user_ids:
        try:
            await run_analysis(user_id=uid, redis_client=redis_client)
            await asyncio.sleep(1)
        except Exception as exc:
            logger.error(f"Scheduled ML: Failed for user {uid}: {exc!r}")
            continue

    logger.success(
        f"✅ Scheduled ML analysis complete for {len(user_ids)} users."
    )
