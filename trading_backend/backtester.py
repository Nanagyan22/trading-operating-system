# =============================================================================
# backtester.py
# Professional Trading Operations Platform — Historical Replay Engine
# =============================================================================
# Responsibilities:
#   - Handles 'start_replay' Redis commands routed from main_listener.py
#   - Fetches OHLCV (Open/High/Low/Close/Volume) historical candle data from:
#       Primary:   Twelve Data API  (forex, crypto, commodities, indices)
#       Fallback:  Yahoo Finance     (wide asset coverage, no key needed)
#   - Iterates candles chronologically simulating a live market environment
#   - Evaluates pluggable Strategy classes against each candle
#   - Determines trade outcome per candle using strict price comparison rules
#   - Writes granular results to `replay_sessions` and `replay_trades` tables
#   - Computes aggregate metrics: Win Rate, Max Drawdown, Total P&L, Sharpe Ratio
#   - Publishes real-time progress events to Redis so Laravel UI shows a
#     live progress bar during long replays
#   - Supports pause/cancel via a Redis flag key checked each candle iteration
#   - Full error recovery: marks replay_session as 'failed' with error_message
#     if any unrecoverable error occurs mid-replay
# =============================================================================

from __future__ import annotations

import asyncio
import os
from dataclasses import dataclass, field
from datetime import datetime, timedelta
from decimal import Decimal, ROUND_HALF_UP
from enum import Enum
from typing import Optional, AsyncIterator

import httpx
import pandas as pd
import redis.asyncio as aioredis
from dotenv import load_dotenv
from loguru import logger
from sqlalchemy import update, select

from db_manager import (
    get_session,
    ReplaySession,
    ReplayTrade,
    Trade,
)

load_dotenv()

# =============================================================================
# CONFIGURATION
# =============================================================================

TWELVE_DATA_API_KEY: str = os.getenv("TWELVE_DATA_API_KEY", "")
PAYOUT_RATE: float = float(os.getenv("BACKTESTER_PAYOUT_RATE", "0.82"))
HTTP_TIMEOUT: int = int(os.getenv("BACKTESTER_HTTP_TIMEOUT", "30"))

# How many candles to fetch per API request (Twelve Data max: 5000)
CANDLES_PER_REQUEST: int = int(os.getenv("BACKTESTER_CANDLES_PER_REQUEST", "500"))

# Redis key prefix for cancel/pause flags
# Laravel sets  trading.replay.{session_id}.cancel = "1"  to abort mid-replay
CANCEL_FLAG_PREFIX: str = "trading.replay"

# Progress event publish interval (every N candles)
PROGRESS_PUBLISH_INTERVAL: int = int(os.getenv("BACKTESTER_PROGRESS_INTERVAL", "50"))

# Tie threshold: if candle body is less than this % of price, mark as tie
TIE_THRESHOLD_PCT: float = float(os.getenv("BACKTESTER_TIE_THRESHOLD_PCT", "0.0001"))

# Default stake amount used in replays if not specified
DEFAULT_REPLAY_STAKE: float = float(os.getenv("BACKTESTER_DEFAULT_STAKE", "1.0"))


# =============================================================================
# ENUMS
# =============================================================================

class ReplayStatus(str, Enum):
    PENDING   = "pending"
    RUNNING   = "running"
    COMPLETED = "completed"
    FAILED    = "failed"
    CANCELLED = "cancelled"


class TradeOutcome(str, Enum):
    WON  = "won"
    LOST = "lost"
    TIE  = "tie"


class CandleTimeframe(str, Enum):
    """Canonical timeframe strings used across the platform."""
    M1  = "1min"
    M5  = "5min"
    M15 = "15min"
    M30 = "30min"
    H1  = "1h"
    H4  = "4h"
    D1  = "1day"

    @classmethod
    def from_string(cls, value: str) -> "CandleTimeframe":
        """Normalize user-supplied timeframe string."""
        mapping = {
            "1m": cls.M1,  "1min": cls.M1,  "m1": cls.M1,
            "5m": cls.M5,  "5min": cls.M5,  "m5": cls.M5,
            "15m": cls.M15,"15min": cls.M15, "m15": cls.M15,
            "30m": cls.M30,"30min": cls.M30, "m30": cls.M30,
            "1h": cls.H1,  "h1": cls.H1,    "60m": cls.H1,
            "4h": cls.H4,  "h4": cls.H4,
            "1d": cls.D1,  "1day": cls.D1,  "d1": cls.D1, "daily": cls.D1,
        }
        normalized = mapping.get(value.lower().strip())
        if not normalized:
            logger.warning(f"Unknown timeframe '{value}' — defaulting to 1min.")
            return cls.M1
        return normalized

    def to_yahoo_interval(self) -> str:
        mapping = {
            "1min": "1m", "5min": "5m", "15min": "15m",
            "30min": "30m", "1h": "60m", "4h": "1h",
            "1day": "1d",
        }
        return mapping.get(self.value, "1m")

    def to_seconds(self) -> int:
        mapping = {
            "1min": 60, "5min": 300, "15min": 900,
            "30min": 1800, "1h": 3600, "4h": 14400, "1day": 86400,
        }
        return mapping.get(self.value, 60)


# =============================================================================
# DATA STRUCTURES
# =============================================================================

@dataclass
class OHLCVCandle:
    """A single OHLCV candle bar."""
    timestamp: datetime
    open:   float
    high:   float
    low:    float
    close:  float
    volume: float = 0.0
    asset:  str   = ""
    timeframe: str = ""


@dataclass
class StrategySignal:
    """
    A trading signal emitted by a Strategy for a given candle.
    direction=None means the strategy abstains on that candle.
    """
    direction: Optional[str]     # 'call' | 'put' | None
    confidence: float = 1.0      # 0.0 – 1.0 signal strength
    reason: str = ""             # Human-readable explanation e.g. "RSI oversold"
    metadata: dict = field(default_factory=dict)


@dataclass
class ReplayMetrics:
    """
    Running aggregate metrics updated after each candle.
    Finalized and written to replay_sessions at completion.
    """
    total_trades:   int = 0
    winning_trades: int = 0
    losing_trades:  int = 0
    tie_trades:     int = 0
    total_pl:       Decimal = Decimal("0.0000")
    peak_balance:   Decimal = Decimal("0.0000")
    max_drawdown:   Decimal = Decimal("0.0000")
    balance:        Decimal = Decimal("0.0000")

    # For Sharpe ratio calculation
    pl_history: list[float] = field(default_factory=list)

    def win_rate(self) -> Decimal:
        if self.total_trades == 0:
            return Decimal("0.0000")
        return (
            Decimal(str(self.winning_trades)) / Decimal(str(self.total_trades))
        ).quantize(Decimal("0.0001"), rounding=ROUND_HALF_UP)

    def update_drawdown(self) -> None:
        """Recalculate max drawdown after each trade."""
        if self.balance > self.peak_balance:
            self.peak_balance = self.balance
        if self.peak_balance > 0:
            drawdown = self.peak_balance - self.balance
            if drawdown > self.max_drawdown:
                self.max_drawdown = drawdown

    def sharpe_ratio(self) -> float:
        """
        Simplified Sharpe Ratio using per-trade P&L as returns.
        Sharpe = mean(returns) / std(returns)
        A value > 1.0 is generally considered acceptable.
        """
        if len(self.pl_history) < 2:
            return 0.0
        series = pd.Series(self.pl_history)
        std = series.std()
        if std == 0:
            return 0.0
        return round(float(series.mean() / std), 4)

    def to_dict(self) -> dict:
        return {
            "total_trades":   self.total_trades,
            "winning_trades": self.winning_trades,
            "losing_trades":  self.losing_trades,
            "tie_trades":     self.tie_trades,
            "win_rate":       float(self.win_rate()),
            "total_pl":       float(self.total_pl),
            "max_drawdown":   float(self.max_drawdown),
            "sharpe_ratio":   self.sharpe_ratio(),
        }


# =============================================================================
# ASSET SYMBOL MAPPERS
# =============================================================================

class BacktestSymbolMapper:
    """Maps canonical asset names to API-specific historical data symbols."""

    TWELVE_DATA: dict[str, str] = {
        "EUR/USD": "EUR/USD", "GBP/USD": "GBP/USD",
        "USD/JPY": "USD/JPY", "AUD/USD": "AUD/USD",
        "USD/CAD": "USD/CAD", "USD/CHF": "USD/CHF",
        "NZD/USD": "NZD/USD", "EUR/GBP": "EUR/GBP",
        "EUR/JPY": "EUR/JPY", "GBP/JPY": "GBP/JPY",
        "AUD/CAD": "AUD/CAD", "AUD/NZD": "AUD/NZD",
        "CAD/JPY": "CAD/JPY", "CHF/JPY": "CHF/JPY",
        "EUR/CHF": "EUR/CHF", "EUR/AUD": "EUR/AUD",
        "EUR/CAD": "EUR/CAD", "EUR/NZD": "EUR/NZD",
        "GBP/AUD": "GBP/AUD", "GBP/CAD": "GBP/CAD",
        "GBP/CHF": "GBP/CHF", "GBP/NZD": "GBP/NZD",
        "BTC/USD": "BTC/USD", "ETH/USD": "ETH/USD",
        "XRP/USD": "XRP/USD", "LTC/USD": "LTC/USD",
        "BNB/USD": "BNB/USD", "SOL/USD": "SOL/USD",
        "ADA/USD": "ADA/USD", "DOGE/USD": "DOGE/USD",
        "XAU/USD": "XAU/USD", "XAG/USD": "XAG/USD",
        "WTI/USD": "WTI/USD",
        # Strip OTC suffix — use real data for OTC simulation
        "EUR/USD (OTC)": "EUR/USD", "GBP/USD (OTC)": "GBP/USD",
        "USD/JPY (OTC)": "USD/JPY", "AUD/USD (OTC)": "AUD/USD",
        "USD/CAD (OTC)": "USD/CAD", "XAU/USD (OTC)": "XAU/USD",
    }

    YAHOO_FINANCE: dict[str, str] = {
        "EUR/USD": "EURUSD=X", "GBP/USD": "GBPUSD=X",
        "USD/JPY": "JPY=X",    "AUD/USD": "AUDUSD=X",
        "USD/CAD": "CAD=X",    "USD/CHF": "CHF=X",
        "NZD/USD": "NZDUSD=X", "EUR/GBP": "EURGBP=X",
        "EUR/JPY": "EURJPY=X", "GBP/JPY": "GBPJPY=X",
        "AUD/CAD": "AUDCAD=X", "AUD/NZD": "AUDNZD=X",
        "CAD/JPY": "CADJPY=X", "CHF/JPY": "CHFJPY=X",
        "EUR/CHF": "EURCHF=X", "EUR/AUD": "EURAUD=X",
        "EUR/CAD": "EURCAD=X", "EUR/NZD": "EURNZD=X",
        "GBP/AUD": "GBPAUD=X", "GBP/CAD": "GBPCAD=X",
        "GBP/CHF": "GBPCHF=X", "GBP/NZD": "GBPNZD=X",
        "BTC/USD": "BTC-USD",  "ETH/USD": "ETH-USD",
        "XRP/USD": "XRP-USD",  "LTC/USD": "LTC-USD",
        "BNB/USD": "BNB-USD",  "SOL/USD": "SOL-USD",
        "ADA/USD": "ADA-USD",  "DOGE/USD": "DOGE-USD",
        "XAU/USD": "GC=F",     "XAG/USD": "SI=F",
        "WTI/USD": "CL=F",     "US30": "^DJI",
        "NAS100": "^NDX",      "SPX500": "^GSPC",
        # OTC fallback to real data
        "EUR/USD (OTC)": "EURUSD=X", "GBP/USD (OTC)": "GBPUSD=X",
        "USD/JPY (OTC)": "JPY=X",    "XAU/USD (OTC)": "GC=F",
    }

    @classmethod
    def to_twelve_data(cls, asset: str) -> Optional[str]:
        return cls.TWELVE_DATA.get(asset)

    @classmethod
    def to_yahoo(cls, asset: str) -> Optional[str]:
        return cls.YAHOO_FINANCE.get(asset)


# =============================================================================
# HISTORICAL DATA FETCHERS
# =============================================================================

class TwelveDataFetcher:
    """
    Fetches historical OHLCV candles from Twelve Data API.
    Free tier: 800 calls/day — sufficient for moderate replay usage.
    """
    BASE_URL = "https://api.twelvedata.com/time_series"

    @staticmethod
    async def fetch(
        asset: str,
        timeframe: CandleTimeframe,
        start_date: Optional[str],
        end_date: Optional[str],
        client: httpx.AsyncClient,
    ) -> list[OHLCVCandle]:
        symbol = BacktestSymbolMapper.to_twelve_data(asset)
        if not symbol or not TWELVE_DATA_API_KEY:
            return []

        params = {
            "symbol":      symbol,
            "interval":    timeframe.value,
            "outputsize":  CANDLES_PER_REQUEST,
            "apikey":      TWELVE_DATA_API_KEY,
            "format":      "JSON",
            "order":       "ASC",
        }
        if start_date:
            params["start_date"] = start_date
        if end_date:
            params["end_date"] = end_date

        try:
            logger.debug(
                f"TwelveData OHLCV | {asset} ({symbol}) | "
                f"{timeframe.value} | {start_date} → {end_date}"
            )
            resp = await client.get(
                TwelveDataFetcher.BASE_URL,
                params=params,
                timeout=HTTP_TIMEOUT,
            )
            resp.raise_for_status()
            data = resp.json()

            if data.get("status") == "error":
                logger.warning(
                    f"TwelveData error response for {asset}: {data.get('message')}"
                )
                return []

            raw_candles = data.get("values", [])
            candles = []
            for c in raw_candles:
                try:
                    candles.append(OHLCVCandle(
                        timestamp=datetime.strptime(c["datetime"], "%Y-%m-%d %H:%M:%S"),
                        open=float(c["open"]),
                        high=float(c["high"]),
                        low=float(c["low"]),
                        close=float(c["close"]),
                        volume=float(c.get("volume", 0)),
                        asset=asset,
                        timeframe=timeframe.value,
                    ))
                except (KeyError, ValueError):
                    continue

            logger.info(
                f"✅ TwelveData fetched {len(candles)} candles "
                f"for {asset} ({timeframe.value})"
            )
            return candles

        except httpx.TimeoutException:
            logger.warning(f"TwelveData timeout for {asset}")
        except httpx.HTTPStatusError as exc:
            logger.warning(
                f"TwelveData HTTP {exc.response.status_code} for {asset}"
            )
        except Exception as exc:
            logger.warning(f"TwelveData exception for {asset}: {exc!r}")

        return []


class YahooFinanceFetcher:
    """
    Fetches historical OHLCV candles from Yahoo Finance (no API key required).
    Used as fallback when Twelve Data fails or key is absent.
    """
    BASE_URL = "https://query1.finance.yahoo.com/v8/finance/chart/{ticker}"

    # Yahoo Finance interval limitations:
    # 1m/5m/15m/30m → max 60 days history
    # 60m           → max 730 days history
    # 1d            → max 10 years history
    MAX_DAYS: dict[str, int] = {
        "1m": 7, "5m": 60, "15m": 60, "30m": 60,
        "60m": 730, "1h": 730, "1d": 3650,
    }

    @staticmethod
    async def fetch(
        asset: str,
        timeframe: CandleTimeframe,
        start_date: Optional[str],
        end_date: Optional[str],
        client: httpx.AsyncClient,
    ) -> list[OHLCVCandle]:
        ticker = BacktestSymbolMapper.to_yahoo(asset)
        if not ticker:
            return []

        yahoo_interval = timeframe.to_yahoo_interval()
        params: dict = {"interval": yahoo_interval}

        # Convert date strings to Unix timestamps for Yahoo Finance
        if start_date:
            try:
                dt_start = datetime.strptime(start_date, "%Y-%m-%d")
                params["period1"] = int(dt_start.timestamp())
            except ValueError:
                pass
        if end_date:
            try:
                dt_end = datetime.strptime(end_date, "%Y-%m-%d")
                params["period2"] = int(dt_end.timestamp())
            except ValueError:
                pass

        # If no dates specified, fall back to a default range
        if "period1" not in params:
            params["range"] = "1mo"

        try:
            url = YahooFinanceFetcher.BASE_URL.format(ticker=ticker)
            logger.debug(
                f"YahooFinance OHLCV | {asset} ({ticker}) | "
                f"{yahoo_interval} | {start_date} → {end_date}"
            )
            resp = await client.get(
                url,
                params=params,
                headers={
                    "User-Agent": (
                        "Mozilla/5.0 (Windows NT 10.0; Win64; x64) "
                        "AppleWebKit/537.36"
                    )
                },
                timeout=HTTP_TIMEOUT,
            )
            resp.raise_for_status()
            data = resp.json()

            result = data.get("chart", {}).get("result", [])
            if not result:
                logger.warning(f"YahooFinance: Empty result for {ticker}")
                return []

            chart = result[0]
            timestamps = chart.get("timestamp", [])
            ohlcv = chart.get("indicators", {}).get("quote", [{}])[0]

            opens   = ohlcv.get("open", [])
            highs   = ohlcv.get("high", [])
            lows    = ohlcv.get("low", [])
            closes  = ohlcv.get("close", [])
            volumes = ohlcv.get("volume", [])

            candles = []
            for i, ts in enumerate(timestamps):
                try:
                    o = opens[i]
                    h = highs[i]
                    l = lows[i]
                    c = closes[i]
                    # Skip candles with None values (market closed periods)
                    if any(v is None for v in (o, h, l, c)):
                        continue
                    candles.append(OHLCVCandle(
                        timestamp=datetime.fromtimestamp(ts),
                        open=float(o),
                        high=float(h),
                        low=float(l),
                        close=float(c),
                        volume=float(volumes[i]) if volumes[i] else 0.0,
                        asset=asset,
                        timeframe=yahoo_interval,
                    ))
                except (IndexError, TypeError, ValueError):
                    continue

            # Sort ascending by timestamp
            candles.sort(key=lambda x: x.timestamp)
            logger.info(
                f"✅ YahooFinance fetched {len(candles)} candles "
                f"for {asset} ({yahoo_interval})"
            )
            return candles

        except httpx.TimeoutException:
            logger.warning(f"YahooFinance timeout for {asset}")
        except httpx.HTTPStatusError as exc:
            logger.warning(
                f"YahooFinance HTTP {exc.response.status_code} for {asset}"
            )
        except Exception as exc:
            logger.warning(f"YahooFinance exception for {asset}: {exc!r}")

        return []


class CandleDataManager:
    """
    Orchestrates multi-provider historical data fetching.
    Returns a sorted, deduplicated list of OHLCVCandle objects.
    """

    def __init__(self) -> None:
        self._client: Optional[httpx.AsyncClient] = None

    async def _get_client(self) -> httpx.AsyncClient:
        if self._client is None or self._client.is_closed:
            self._client = httpx.AsyncClient(
                http2=True,
                follow_redirects=True,
            )
        return self._client

    async def get_candles(
        self,
        asset: str,
        timeframe: CandleTimeframe,
        start_date: Optional[str] = None,
        end_date:   Optional[str] = None,
    ) -> list[OHLCVCandle]:
        """
        Fetch candles with provider fallback chain.
        Returns sorted list of candles or raises RuntimeError if all fail.
        """
        client = await self._get_client()

        # Provider cascade
        candles = (
            await TwelveDataFetcher.fetch(
                asset, timeframe, start_date, end_date, client
            )
            or await YahooFinanceFetcher.fetch(
                asset, timeframe, start_date, end_date, client
            )
        )

        if not candles:
            raise RuntimeError(
                f"No historical candle data available for "
                f"asset='{asset}' timeframe='{timeframe.value}' "
                f"range='{start_date}' → '{end_date}'. "
                f"Both TwelveData and YahooFinance returned empty."
            )

        # Deduplicate by timestamp
        seen: set[datetime] = set()
        unique = []
        for c in candles:
            if c.timestamp not in seen:
                seen.add(c.timestamp)
                unique.append(c)

        unique.sort(key=lambda x: x.timestamp)
        logger.info(
            f"📊 CandleDataManager: {len(unique)} unique candles ready "
            f"for {asset} ({timeframe.value})"
        )
        return unique

    async def close(self) -> None:
        if self._client and not self._client.is_closed:
            await self._client.aclose()


# =============================================================================
# STRATEGY ENGINE
# =============================================================================
# Strategies are pure functions/classes that receive a list of candles
# (current candle + lookback window) and return a StrategySignal.
# New strategies can be added here without touching any other module.

class BaseStrategy:
    """Abstract base for all backtest strategies."""
    name: str = "base"
    min_candles_required: int = 1

    def generate_signal(
        self,
        candles: list[OHLCVCandle],
        current_index: int,
    ) -> StrategySignal:
        """
        Evaluate candles up to current_index and return a signal.

        Args:
            candles:       Full candle list (read-only).
            current_index: Index of the current candle to evaluate.

        Returns:
            StrategySignal — direction='call'|'put'|None
        """
        raise NotImplementedError


class CandleColorStrategy(BaseStrategy):
    """
    Simple candle color (momentum) strategy.
    CALL: current candle close > open (green candle)
    PUT:  current candle close < open (red candle)
    Abstain: Doji candle (body < 10% of range)
    """
    name = "candle_color"
    min_candles_required = 1

    def generate_signal(
        self, candles: list[OHLCVCandle], current_index: int
    ) -> StrategySignal:
        c = candles[current_index]
        body = abs(c.close - c.open)
        full_range = c.high - c.low
        # Doji: body is less than 10% of the full candle range
        if full_range > 0 and body / full_range < 0.10:
            return StrategySignal(direction=None, reason="Doji candle — abstain")

        if c.close > c.open:
            return StrategySignal(
                direction="call",
                confidence=min(1.0, body / full_range) if full_range > 0 else 0.5,
                reason=f"Green candle | open={c.open} close={c.close}",
            )
        return StrategySignal(
            direction="put",
            confidence=min(1.0, body / full_range) if full_range > 0 else 0.5,
            reason=f"Red candle | open={c.open} close={c.close}",
        )


class RSIStrategy(BaseStrategy):
    """
    RSI (Relative Strength Index) mean reversion strategy.
    CALL: RSI < 30 (oversold)
    PUT:  RSI > 70 (overbought)
    Uses 14-period RSI by default.
    """
    name = "rsi_14"
    min_candles_required = 15  # Need at least 15 candles for RSI(14)

    def __init__(self, period: int = 14, oversold: float = 30, overbought: float = 70):
        self.period = period
        self.oversold = oversold
        self.overbought = overbought

    def _compute_rsi(self, closes: list[float]) -> float:
        """Wilder's RSI calculation."""
        if len(closes) < self.period + 1:
            return 50.0  # Neutral if not enough data

        deltas = [closes[i] - closes[i - 1] for i in range(1, len(closes))]
        gains = [d for d in deltas if d > 0]
        losses = [abs(d) for d in deltas if d < 0]

        # Use last `period` values
        recent_deltas = deltas[-(self.period):]
        avg_gain = sum(d for d in recent_deltas if d > 0) / self.period
        avg_loss = sum(abs(d) for d in recent_deltas if d < 0) / self.period

        if avg_loss == 0:
            return 100.0
        rs = avg_gain / avg_loss
        return round(100 - (100 / (1 + rs)), 2)

    def generate_signal(
        self, candles: list[OHLCVCandle], current_index: int
    ) -> StrategySignal:
        if current_index < self.min_candles_required:
            return StrategySignal(direction=None, reason="Insufficient candles for RSI")

        closes = [candles[i].close for i in range(max(0, current_index - 50), current_index + 1)]
        rsi = self._compute_rsi(closes)

        if rsi < self.oversold:
            confidence = round((self.oversold - rsi) / self.oversold, 4)
            return StrategySignal(
                direction="call",
                confidence=min(1.0, confidence),
                reason=f"RSI oversold: {rsi}",
                metadata={"rsi": rsi},
            )
        if rsi > self.overbought:
            confidence = round((rsi - self.overbought) / (100 - self.overbought), 4)
            return StrategySignal(
                direction="put",
                confidence=min(1.0, confidence),
                reason=f"RSI overbought: {rsi}",
                metadata={"rsi": rsi},
            )
        return StrategySignal(
            direction=None,
            reason=f"RSI neutral: {rsi}",
            metadata={"rsi": rsi},
        )


class BollingerBandStrategy(BaseStrategy):
    """
    Bollinger Band breakout/mean-reversion strategy.
    CALL: price closes below lower band (expect reversion up)
    PUT:  price closes above upper band (expect reversion down)
    Uses 20-period SMA with 2.0 standard deviation bands.
    """
    name = "bollinger_bands_20"
    min_candles_required = 20

    def __init__(self, period: int = 20, std_dev: float = 2.0):
        self.period = period
        self.std_dev = std_dev

    def generate_signal(
        self, candles: list[OHLCVCandle], current_index: int
    ) -> StrategySignal:
        if current_index < self.min_candles_required:
            return StrategySignal(direction=None, reason="Insufficient candles for BB")

        window = [
            candles[i].close
            for i in range(current_index - self.period + 1, current_index + 1)
        ]
        series = pd.Series(window)
        sma = series.mean()
        std = series.std()
        upper = sma + self.std_dev * std
        lower = sma - self.std_dev * std
        current_close = candles[current_index].close

        if current_close < lower:
            return StrategySignal(
                direction="call",
                confidence=round(min(1.0, (lower - current_close) / (std + 1e-9)), 4),
                reason=f"Below lower BB | close={current_close:.5f} lower={lower:.5f}",
                metadata={"sma": sma, "upper": upper, "lower": lower, "std": std},
            )
        if current_close > upper:
            return StrategySignal(
                direction="put",
                confidence=round(min(1.0, (current_close - upper) / (std + 1e-9)), 4),
                reason=f"Above upper BB | close={current_close:.5f} upper={upper:.5f}",
                metadata={"sma": sma, "upper": upper, "lower": lower, "std": std},
            )
        return StrategySignal(
            direction=None,
            reason=f"Inside BB | close={current_close:.5f} [{lower:.5f}, {upper:.5f}]",
            metadata={"sma": sma, "upper": upper, "lower": lower},
        )


class MovingAverageCrossStrategy(BaseStrategy):
    """
    Dual Moving Average crossover strategy.
    CALL: fast MA crosses above slow MA (bullish crossover)
    PUT:  fast MA crosses below slow MA (bearish crossover)
    Default: 5-period fast, 20-period slow.
    """
    name = "ma_cross_5_20"
    min_candles_required = 21

    def __init__(self, fast: int = 5, slow: int = 20):
        self.fast = fast
        self.slow = slow
        self.min_candles_required = slow + 1

    def _sma(self, candles: list[OHLCVCandle], idx: int, period: int) -> float:
        start = max(0, idx - period + 1)
        window = [candles[i].close for i in range(start, idx + 1)]
        return sum(window) / len(window)

    def generate_signal(
        self, candles: list[OHLCVCandle], current_index: int
    ) -> StrategySignal:
        if current_index < self.min_candles_required:
            return StrategySignal(direction=None, reason="Insufficient candles for MA Cross")

        fast_now  = self._sma(candles, current_index,     self.fast)
        fast_prev = self._sma(candles, current_index - 1, self.fast)
        slow_now  = self._sma(candles, current_index,     self.slow)
        slow_prev = self._sma(candles, current_index - 1, self.slow)

        bullish_cross = fast_prev <= slow_prev and fast_now > slow_now
        bearish_cross = fast_prev >= slow_prev and fast_now < slow_now

        if bullish_cross:
            return StrategySignal(
                direction="call",
                confidence=0.75,
                reason=f"Bullish MA cross | fast={fast_now:.5f} slow={slow_now:.5f}",
                metadata={"fast_ma": fast_now, "slow_ma": slow_now},
            )
        if bearish_cross:
            return StrategySignal(
                direction="put",
                confidence=0.75,
                reason=f"Bearish MA cross | fast={fast_now:.5f} slow={slow_now:.5f}",
                metadata={"fast_ma": fast_now, "slow_ma": slow_now},
            )
        return StrategySignal(
            direction=None,
            reason="No MA crossover",
            metadata={"fast_ma": fast_now, "slow_ma": slow_now},
        )


# Registry: strategy_id (from DB/Laravel) → Strategy class instance
# When Laravel sends {"command": "start_replay", "strategy_id": 2}
# we look up strategy_id=2 here to find the right strategy.
STRATEGY_REGISTRY: dict[int, BaseStrategy] = {
    1: CandleColorStrategy(),
    2: RSIStrategy(),
    3: BollingerBandStrategy(),
    4: MovingAverageCrossStrategy(),
    # Add new strategies here as they are developed
}

DEFAULT_STRATEGY_ID: int = 1


def resolve_strategy(strategy_id: Optional[int]) -> BaseStrategy:
    """
    Resolve a strategy_id to its BaseStrategy instance.
    Falls back to default strategy if ID not found.
    """
    if strategy_id and strategy_id in STRATEGY_REGISTRY:
        strategy = STRATEGY_REGISTRY[strategy_id]
        logger.info(f"✅ Strategy resolved: id={strategy_id} name={strategy.name}")
        return strategy
    logger.warning(
        f"⚠️ Strategy id={strategy_id} not found in registry. "
        f"Falling back to default (id={DEFAULT_STRATEGY_ID})."
    )
    return STRATEGY_REGISTRY[DEFAULT_STRATEGY_ID]


# =============================================================================
# OUTCOME EVALUATOR
# =============================================================================

def evaluate_candle_outcome(
    signal: StrategySignal,
    entry_candle: OHLCVCandle,
    exit_candle: OHLCVCandle,
    stake_amount: float,
    payout_rate: float = PAYOUT_RATE,
) -> tuple[TradeOutcome, Decimal]:
    """
    Determine the outcome of a replay trade by comparing entry candle
    close price vs exit candle close price, in the signal direction.

    For binary options simulation:
        CALL wins if exit_close > entry_close
        PUT  wins if exit_close < entry_close
        TIE  if price movement is below TIE_THRESHOLD_PCT

    Args:
        signal:        The strategy signal that triggered the trade.
        entry_candle:  Candle at trade open.
        exit_candle:   Candle at trade close/expiry.
        stake_amount:  Capital risked.
        payout_rate:   Broker payout multiplier.

    Returns:
        Tuple of (TradeOutcome, net profit_loss as Decimal)
    """
    entry_price = entry_candle.close
    exit_price  = exit_candle.close

    if entry_price == 0:
        return TradeOutcome.LOST, Decimal(str(-stake_amount))

    price_change_pct = abs(exit_price - entry_price) / entry_price

    # Tie: market barely moved
    if price_change_pct < TIE_THRESHOLD_PCT:
        return TradeOutcome.TIE, Decimal("0.0000")

    direction = (signal.direction or "").lower()
    price_went_up = exit_price > entry_price

    if direction in ("call", "buy", "up"):
        won = price_went_up
    elif direction in ("put", "sell", "down"):
        won = not price_went_up
    else:
        return TradeOutcome.LOST, Decimal(str(-stake_amount))

    if won:
        pl = (
            Decimal(str(stake_amount)) * Decimal(str(payout_rate))
        ).quantize(Decimal("0.0001"), rounding=ROUND_HALF_UP)
        return TradeOutcome.WON, pl
    else:
        pl = -(
            Decimal(str(stake_amount)).quantize(Decimal("0.0001"), rounding=ROUND_HALF_UP)
        )
        return TradeOutcome.LOST, pl


# =============================================================================
# DATABASE OPERATIONS
# =============================================================================

async def _create_replay_session_record(
    session_id: int,
    asset: str,
    strategy_id: Optional[int],
    timeframe: str,
    start_date: Optional[str],
    end_date: Optional[str],
) -> None:
    """Mark replay session as 'running' and record start metadata."""
    async with get_session() as db:
        await db.execute(
            update(ReplaySession)
            .where(ReplaySession.id == session_id)
            .values(
                asset=asset,
                strategy_id=strategy_id,
                # 🔥 FIX: 'timeframe' removed to prevent MySQL Unknown Column error
                start_date=(
                    datetime.strptime(start_date, "%Y-%m-%d")
                    if start_date else None
                ),
                end_date=(
                    datetime.strptime(end_date, "%Y-%m-%d")
                    if end_date else None
                ),
                status=ReplayStatus.RUNNING.value,
                started_at=datetime.utcnow(),
            )
        )
    logger.info(f"📋 ReplaySession {session_id} → status=running")


async def _insert_replay_trade(
    session_id: int,
    asset: str,
    signal: StrategySignal,
    entry_candle: OHLCVCandle,
    exit_candle: OHLCVCandle,
    outcome: TradeOutcome,
    profit_loss: Decimal,
    stake_amount: float,
) -> None:
    """Insert a single replay trade result into replay_trades table."""
    async with get_session() as db:
        record = ReplayTrade(
            session_id=session_id,
            asset=asset,                    # ALWAYS 'asset', never 'symbol'
            direction=signal.direction or "unknown",
            stake_amount=Decimal(str(stake_amount)),
            entry_price=Decimal(str(entry_candle.close)),
            exit_price=Decimal(str(exit_candle.close)),
            entry_time=entry_candle.timestamp,
            exit_time=exit_candle.timestamp,
            status=outcome.value,           # STRICT: won | lost | tie
            profit_loss=profit_loss,
            signal_metadata={
                "strategy_reason": signal.reason,
                "confidence": signal.confidence,
                **signal.metadata,
            },
            created_at=datetime.utcnow(),
        )
        db.add(record)


async def _finalize_replay_session(
    session_id: int,
    metrics: ReplayMetrics,
    status: ReplayStatus,
    error_message: Optional[str] = None,
) -> None:
    """Write final aggregate metrics to replay_sessions and mark complete/failed."""
    async with get_session() as db:
        await db.execute(
            update(ReplaySession)
            .where(ReplaySession.id == session_id)
            .values(
                status=status.value,
                total_trades=metrics.total_trades,
                winning_trades=metrics.winning_trades,
                losing_trades=metrics.losing_trades,
                tie_trades=metrics.tie_trades,
                win_rate=metrics.win_rate(),
                total_profit_loss=metrics.total_pl,
                max_drawdown=metrics.max_drawdown,
                completed_at=datetime.utcnow(),
                error_message=error_message,
            )
        )
    logger.info(
        f"📊 ReplaySession {session_id} finalized | "
        f"status={status.value} | trades={metrics.total_trades} | "
        f"win_rate={float(metrics.win_rate()):.2%} | "
        f"total_pl={float(metrics.total_pl):.4f} | "
        f"max_dd={float(metrics.max_drawdown):.4f}"
    )


# =============================================================================
# CANCEL FLAG CHECKER
# =============================================================================

async def _is_cancelled(
    redis_client: aioredis.Redis,
    session_id: int,
) -> bool:
    """
    Check if Laravel has set a cancel flag for this replay session.
    Laravel sets the key: trading.replay.{session_id}.cancel = "1"
    """
    flag_key = f"{CANCEL_FLAG_PREFIX}.{session_id}.cancel"
    val = await redis_client.get(flag_key)
    if val == "1":
        logger.warning(f"🚩 Cancel flag detected for ReplaySession {session_id}")
        # Clean up the flag
        await redis_client.delete(flag_key)
        return True
    return False


# =============================================================================
# CORE REPLAY ENGINE
# =============================================================================

async def run_replay(
    session_id: int,
    strategy_id: Optional[int],
    asset: Optional[str],
    timeframe: Optional[str],
    start_date: Optional[str],
    end_date: Optional[str],
    redis_client: aioredis.Redis,
) -> None:
    """
    Main replay entry point. Called by main_listener.handle_start_replay().

    Full Replay Lifecycle:
        1.  Validate and resolve all parameters
        2.  Update replay_session record to 'running'
        3.  Fetch historical OHLCV candles (TwelveData → Yahoo fallback)
        4.  Iterate candles chronologically:
              a. Ask strategy for a signal
              b. Skip if strategy abstains
              c. Determine exit candle (next candle after signal)
              d. Evaluate outcome (won/lost/tie)
              e. Update running metrics + drawdown
              f. Insert replay_trade record
              g. Publish progress event every N candles
              h. Check cancel flag every N candles
        5.  Finalize: write aggregate metrics → replay_sessions
        6.  Publish replay_completed event to Redis (Laravel updates UI)

    Args:
        session_id:  PK of the replay_sessions record (created by Laravel).
        strategy_id: Which strategy to test (maps to STRATEGY_REGISTRY).
        asset:       Canonical asset string (the `asset` column value).
        timeframe:   Candle timeframe string (e.g. '1m', '5m', '1h').
        start_date:  ISO date string 'YYYY-MM-DD' for historical range start.
        end_date:    ISO date string 'YYYY-MM-DD' for historical range end.
        redis_client: Active async Redis client for publishing events.
    """
    from main_listener import publish_event

    logger.info(
        f"⏪ Starting Replay | Session {session_id} | "
        f"asset={asset} tf={timeframe} "
        f"strategy_id={strategy_id} | "
        f"{start_date} → {end_date}"
    )

    # ── Resolve Parameters ────────────────────────────────────────────────────
    resolved_asset     = asset or "EUR/USD"
    resolved_timeframe = CandleTimeframe.from_string(timeframe or "1min")
    resolved_strategy  = resolve_strategy(strategy_id)
    stake_amount       = DEFAULT_REPLAY_STAKE
    metrics            = ReplayMetrics(balance=Decimal(str(1000.0)))  # Virtual $1000 start
    metrics.peak_balance = metrics.balance

    # ── Step 2: Mark Session Running ──────────────────────────────────────────
    try:
        await _create_replay_session_record(
            session_id=session_id,
            asset=resolved_asset,
            strategy_id=strategy_id,
            timeframe=resolved_timeframe.value,
            start_date=start_date,
            end_date=end_date,
        )
    except Exception as exc:
        logger.error(f"❌ Failed to update ReplaySession {session_id}: {exc!r}")
        await publish_event(redis_client, "replay_failed", {
            "session_id": session_id,
            "error": str(exc),
            "reason": "db_session_update_failed",
        })
        return

    # ── Step 3: Fetch Historical Data ─────────────────────────────────────────
    candle_manager = CandleDataManager()
    try:
        candles = await candle_manager.get_candles(
            asset=resolved_asset,
            timeframe=resolved_timeframe,
            start_date=start_date,
            end_date=end_date,
        )
    except RuntimeError as exc:
        logger.error(
            f"❌ ReplaySession {session_id}: Cannot fetch candle data: {exc!r}"
        )
        await _finalize_replay_session(
            session_id, metrics, ReplayStatus.FAILED, str(exc)
        )
        await publish_event(redis_client, "replay_failed", {
            "session_id": session_id,
            "error": str(exc),
            "reason": "candle_data_fetch_failed",
        })
        await candle_manager.close()
        return
    finally:
        await candle_manager.close()

    total_candles = len(candles)
    if total_candles < 2:
        msg = f"Insufficient candles ({total_candles}) for replay — need at least 2."
        logger.error(f"❌ ReplaySession {session_id}: {msg}")
        await _finalize_replay_session(session_id, metrics, ReplayStatus.FAILED, msg)
        await publish_event(redis_client, "replay_failed", {
            "session_id": session_id,
            "error": msg,
        })
        return

    logger.info(
        f"📊 Replay {session_id}: {total_candles} candles loaded. "
        f"Beginning chronological iteration..."
    )

    await publish_event(redis_client, "replay_started", {
        "session_id": session_id,
        "asset": resolved_asset,
        "timeframe": resolved_timeframe.value,
        "strategy": resolved_strategy.name,
        "total_candles": total_candles,
        "start_date": start_date,
        "end_date": end_date,
    })

    # ── Step 4: Candle Iteration Loop ─────────────────────────────────────────
    # We iterate to total_candles - 1 because each trade needs:
    #   entry_candle = candles[i]
    #   exit_candle  = candles[i + 1]  (next candle = trade expiry)
    try:
        for i in range(resolved_strategy.min_candles_required - 1, total_candles - 1):

            # 4a. Check cancel flag every PROGRESS_PUBLISH_INTERVAL candles
            if i % PROGRESS_PUBLISH_INTERVAL == 0:
                if await _is_cancelled(redis_client, session_id):
                    logger.info(
                        f"🛑 ReplaySession {session_id} cancelled at candle {i}."
                    )
                    await _finalize_replay_session(
                        session_id, metrics, ReplayStatus.CANCELLED
                    )
                    await publish_event(redis_client, "replay_cancelled", {
                        "session_id": session_id,
                        "candles_processed": i,
                        "partial_metrics": metrics.to_dict(),
                    })
                    return

                # 4b. Publish progress update
                progress_pct = round((i / (total_candles - 1)) * 100, 1)
                await publish_event(redis_client, "replay_progress", {
                    "session_id": session_id,
                    "progress_pct": progress_pct,
                    "candles_processed": i,
                    "total_candles": total_candles,
                    "current_metrics": metrics.to_dict(),
                    "current_candle_time": candles[i].timestamp.isoformat(),
                })

            # 4c. Generate strategy signal for current candle
            signal = resolved_strategy.generate_signal(candles, i)

            # 4d. Skip if strategy abstains (no directional opinion)
            if signal.direction is None:
                continue

            # 4e. Entry = current candle, Exit = next candle (binary expiry model)
            entry_candle = candles[i]
            exit_candle  = candles[i + 1]

            # 4f. Evaluate outcome
            outcome, pl = evaluate_candle_outcome(
                signal=signal,
                entry_candle=entry_candle,
                exit_candle=exit_candle,
                stake_amount=stake_amount,
                payout_rate=PAYOUT_RATE,
            )

            # 4g. Update running metrics
            metrics.total_trades += 1
            metrics.total_pl += pl
            metrics.balance  += pl
            metrics.pl_history.append(float(pl))

            if outcome == TradeOutcome.WON:
                metrics.winning_trades += 1
            elif outcome == TradeOutcome.LOST:
                metrics.losing_trades += 1
            else:
                metrics.tie_trades += 1

            metrics.update_drawdown()

            logger.debug(
                f"Candle {i}/{total_candles} | "
                f"{signal.direction.upper()} | "
                f"{outcome.value.upper()} | "
                f"PL={float(pl):+.4f} | "
                f"Balance={float(metrics.balance):.4f} | "
                f"Reason: {signal.reason}"
            )

            # 4h. Persist replay trade to DB
            await _insert_replay_trade(
                session_id=session_id,
                asset=resolved_asset,
                signal=signal,
                entry_candle=entry_candle,
                exit_candle=exit_candle,
                outcome=outcome,
                profit_loss=pl,
                stake_amount=stake_amount,
            )

            # Small yield to event loop every 10 candles
            # Prevents the replay from blocking other concurrent tasks
            if i % 10 == 0:
                await asyncio.sleep(0)

    except asyncio.CancelledError:
        logger.warning(f"⚠️ ReplaySession {session_id} task was externally cancelled.")
        await _finalize_replay_session(
            session_id, metrics, ReplayStatus.CANCELLED
        )
        return

    except Exception as exc:
        logger.exception(
            f"💥 Unhandled error during replay candle loop "
            f"for Session {session_id}: {exc!r}"
        )
        await _finalize_replay_session(
            session_id, metrics, ReplayStatus.FAILED, str(exc)
        )
        await publish_event(redis_client, "replay_failed", {
            "session_id": session_id,
            "error": str(exc),
            "reason": "candle_loop_exception",
            "partial_metrics": metrics.to_dict(),
        })
        return

    # ── Step 5: Finalize ──────────────────────────────────────────────────────
    await _finalize_replay_session(
        session_id, metrics, ReplayStatus.COMPLETED
    )

    # ── Step 6: Publish Completion ────────────────────────────────────────────
    final_payload = {
        "session_id": session_id,
        "asset": resolved_asset,
        "timeframe": resolved_timeframe.value,
        "strategy": resolved_strategy.name,
        "total_candles_evaluated": total_candles,
        "sharpe_ratio": metrics.sharpe_ratio(),
        **metrics.to_dict(),
    }

    await publish_event(redis_client, "replay_completed", final_payload)

    logger.success(
        f"🏁 ReplaySession {session_id} COMPLETED | "
        f"Trades={metrics.total_trades} | "
        f"Win={metrics.winning_trades} | "
        f"Loss={metrics.losing_trades} | "
        f"Tie={metrics.tie_trades} | "
        f"WinRate={float(metrics.win_rate()):.2%} | "
        f"TotalPL=${float(metrics.total_pl):+.4f} | "
        f"MaxDD=${float(metrics.max_drawdown):.4f} | "
        f"Sharpe={metrics.sharpe_ratio():.4f}"
    )
