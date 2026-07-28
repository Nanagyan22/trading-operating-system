# =============================================================================
# db_manager.py
# Professional Trading Operations Platform - Database Layer
# =============================================================================
# Responsibilities:
#   - Async SQLAlchemy engine and session factory (MySQL 8 via asyncmy driver)
#   - Declarative ORM models for all platform tables
#   - Reusable async context manager for session handling
#   - Low-level query helpers used by all other modules
# =============================================================================

from __future__ import annotations

import os
from contextlib import asynccontextmanager
from datetime import datetime
from decimal import Decimal
from typing import AsyncGenerator, Optional

from dotenv import load_dotenv
from loguru import logger
from sqlalchemy import (
    BigInteger,
    Boolean,
    DateTime,
    ForeignKey,
    Integer,
    JSON,
    Numeric,
    String,
    Text,
    text,
    update,
)
from sqlalchemy.ext.asyncio import (
    AsyncSession,
    async_sessionmaker,
    create_async_engine,
    AsyncEngine,
)
from sqlalchemy.orm import DeclarativeBase, Mapped, mapped_column, relationship

# -----------------------------------------------------------------------------
# Environment Loading
# -----------------------------------------------------------------------------
load_dotenv()

# -----------------------------------------------------------------------------
# Database Configuration
# -----------------------------------------------------------------------------
DB_HOST: str = os.getenv("DB_HOST", "127.0.0.1")
DB_PORT: str = os.getenv("DB_PORT", "3306")
DB_USER: str = os.getenv("DB_USER", "root")
DB_PASSWORD: str = os.getenv("DB_PASSWORD", "")
DB_NAME: str = os.getenv("DB_NAME", "trading_platform")

DATABASE_URL: str = (
    f"mysql+asyncmy://{DB_USER}:{DB_PASSWORD}@{DB_HOST}:{DB_PORT}/{DB_NAME}"
    "?charset=utf8mb4"
)

# -----------------------------------------------------------------------------
# Engine & Session Factory
# -----------------------------------------------------------------------------
engine: AsyncEngine = create_async_engine(
    DATABASE_URL,
    pool_pre_ping=True,
    pool_size=10,
    max_overflow=20,
    pool_recycle=3600,
    echo=False,
)

AsyncSessionFactory: async_sessionmaker[AsyncSession] = async_sessionmaker(
    bind=engine,
    class_=AsyncSession,
    expire_on_commit=False,
    autoflush=False,
    autocommit=False,
)

# -----------------------------------------------------------------------------
# ORM Declarative Base
# -----------------------------------------------------------------------------
class Base(DeclarativeBase):
    pass

# =============================================================================
# ORM MODELS
# =============================================================================

class Trade(Base):
    __tablename__ = "trades"

    id: Mapped[int] = mapped_column(BigInteger, primary_key=True, autoincrement=True)
    user_id: Mapped[int] = mapped_column(BigInteger, nullable=False, index=True)
    trading_account_id: Mapped[int] = mapped_column(BigInteger, nullable=False, index=True)

    parsed_signal_id: Mapped[Optional[int]] = mapped_column(
        BigInteger,
        ForeignKey("parsed_signals.id", ondelete="SET NULL"),
        nullable=True,
        index=True
    )

    asset: Mapped[str] = mapped_column(String(20), nullable=False)
    direction: Mapped[str] = mapped_column(String(10), nullable=False)
    duration_seconds: Mapped[int] = mapped_column(Integer, nullable=False)
    stake_amount: Mapped[Decimal] = mapped_column(Numeric(12, 2), nullable=False)

    broker_trade_id: Mapped[Optional[str]] = mapped_column(String(100), nullable=True)
    payout_percentage: Mapped[Optional[Decimal]] = mapped_column(Numeric(6, 2), nullable=True)
    entry_price: Mapped[Optional[Decimal]] = mapped_column(Numeric(18, 8), nullable=True)
    exit_price: Mapped[Optional[Decimal]] = mapped_column(Numeric(18, 8), nullable=True)

    status: Mapped[str] = mapped_column(String(20), nullable=False, default="pending")
    profit_loss: Mapped[Optional[Decimal]] = mapped_column(Numeric(12, 2), nullable=True)
    failure_reason: Mapped[Optional[str]] = mapped_column(String(500), nullable=True)

    executed_at: Mapped[Optional[datetime]] = mapped_column(DateTime, nullable=True)
    closed_at: Mapped[Optional[datetime]] = mapped_column(DateTime, nullable=True)
    created_at: Mapped[datetime] = mapped_column(DateTime, nullable=False, default=datetime.utcnow)
    updated_at: Mapped[datetime] = mapped_column(DateTime, nullable=False, default=datetime.utcnow, onupdate=datetime.utcnow)
    deleted_at: Mapped[Optional[datetime]] = mapped_column(DateTime, nullable=True)

    parsed_signal: Mapped[Optional["ParsedSignal"]] = relationship(
        back_populates="trades", lazy="select"
    )

    def __repr__(self) -> str:
        return f"<Trade id={self.id} asset={self.asset} status={self.status}>"


class ParsedSignal(Base):
    __tablename__ = "parsed_signals"

    id: Mapped[int] = mapped_column(BigInteger, primary_key=True, autoincrement=True)

    channel_id: Mapped[Optional[str]] = mapped_column(String(100), nullable=True, index=True)
    channel_name: Mapped[Optional[str]] = mapped_column(String(255), nullable=True)
    message_id: Mapped[Optional[int]] = mapped_column(BigInteger, nullable=True)
    raw_text: Mapped[str] = mapped_column(Text, nullable=False)

    asset: Mapped[Optional[str]] = mapped_column(String(50), nullable=True, index=True)
    direction: Mapped[Optional[str]] = mapped_column(String(10), nullable=True)
    confidence_score: Mapped[Optional[Decimal]] = mapped_column(Numeric(5, 4), nullable=True)
    parsed_duration: Mapped[Optional[int]] = mapped_column(Integer, nullable=True)
    is_valid: Mapped[bool] = mapped_column(Boolean, nullable=False, default=False)
    was_executed: Mapped[bool] = mapped_column(Boolean, nullable=False, default=False)

    signal_time: Mapped[Optional[datetime]] = mapped_column(DateTime, nullable=True)
    created_at: Mapped[datetime] = mapped_column(DateTime, nullable=False, default=datetime.utcnow)

    trades: Mapped[list["Trade"]] = relationship(
        back_populates="parsed_signal", lazy="select"
    )

    def __repr__(self) -> str:
        return f"<ParsedSignal id={self.id} asset={self.asset} direction={self.direction} valid={self.is_valid}>"


class ReplaySession(Base):
    __tablename__ = "replay_sessions"

    id: Mapped[int] = mapped_column(BigInteger, primary_key=True, autoincrement=True)
    strategy_id: Mapped[Optional[int]] = mapped_column(BigInteger, nullable=True, index=True)
    asset: Mapped[str] = mapped_column(String(50), nullable=False)

    # 🔥 FIX: Removed 'timeframe' completely so SQLAlchemy doesn't crash MySQL!

    start_date: Mapped[Optional[datetime]] = mapped_column(DateTime, nullable=True)
    end_date: Mapped[Optional[datetime]] = mapped_column(DateTime, nullable=True)

    total_trades: Mapped[int] = mapped_column(Integer, nullable=False, default=0)
    winning_trades: Mapped[int] = mapped_column(Integer, nullable=False, default=0)
    losing_trades: Mapped[int] = mapped_column(Integer, nullable=False, default=0)
    tie_trades: Mapped[int] = mapped_column(Integer, nullable=False, default=0)
    win_rate: Mapped[Optional[Decimal]] = mapped_column(Numeric(7, 4), nullable=True)
    total_profit_loss: Mapped[Optional[Decimal]] = mapped_column(Numeric(15, 4), nullable=True)
    max_drawdown: Mapped[Optional[Decimal]] = mapped_column(Numeric(15, 4), nullable=True)

    status: Mapped[str] = mapped_column(String(20), nullable=False, default="pending")
    error_message: Mapped[Optional[str]] = mapped_column(Text, nullable=True)

    started_at: Mapped[Optional[datetime]] = mapped_column(DateTime, nullable=True)
    completed_at: Mapped[Optional[datetime]] = mapped_column(DateTime, nullable=True)
    created_at: Mapped[datetime] = mapped_column(DateTime, nullable=False, default=datetime.utcnow)

    replay_trades: Mapped[list["ReplayTrade"]] = relationship(
        back_populates="session", lazy="select"
    )

    def __repr__(self) -> str:
        return f"<ReplaySession id={self.id} asset={self.asset} status={self.status}>"


class ReplayTrade(Base):
    __tablename__ = "replay_trades"

    id: Mapped[int] = mapped_column(BigInteger, primary_key=True, autoincrement=True)
    session_id: Mapped[int] = mapped_column(
        BigInteger, ForeignKey("replay_sessions.id", ondelete="CASCADE"), nullable=False, index=True
    )

    asset: Mapped[str] = mapped_column(String(50), nullable=False)
    direction: Mapped[str] = mapped_column(String(10), nullable=False)
    stake_amount: Mapped[Decimal] = mapped_column(Numeric(15, 4), nullable=False)
    entry_price: Mapped[Optional[Decimal]] = mapped_column(Numeric(20, 8), nullable=True)
    exit_price: Mapped[Optional[Decimal]] = mapped_column(Numeric(20, 8), nullable=True)
    entry_time: Mapped[Optional[datetime]] = mapped_column(DateTime, nullable=True)
    exit_time: Mapped[Optional[datetime]] = mapped_column(DateTime, nullable=True)

    status: Mapped[str] = mapped_column(String(20), nullable=False, default="pending")
    profit_loss: Mapped[Optional[Decimal]] = mapped_column(Numeric(15, 4), nullable=True)

    signal_metadata: Mapped[Optional[dict]] = mapped_column(JSON, nullable=True)
    created_at: Mapped[datetime] = mapped_column(DateTime, nullable=False, default=datetime.utcnow)

    session: Mapped["ReplaySession"] = relationship(
        back_populates="replay_trades", lazy="select"
    )

    def __repr__(self) -> str:
        return f"<ReplayTrade id={self.id} asset={self.asset} status={self.status}>"


class AiRecommendation(Base):
    __tablename__ = "ai_recommendations"

    id: Mapped[int] = mapped_column(BigInteger, primary_key=True, autoincrement=True)
    user_id: Mapped[Optional[int]] = mapped_column(BigInteger, nullable=True, index=True)
    asset: Mapped[Optional[str]] = mapped_column(String(50), nullable=True, index=True)
    strategy_id: Mapped[Optional[int]] = mapped_column(BigInteger, nullable=True, index=True)

    # Mapped to Laravel's DB schema exactly
    trading_account_id: Mapped[Optional[int]] = mapped_column(BigInteger, nullable=True)
    recommendation_type: Mapped[str] = mapped_column(String(50), nullable=False)

    title: Mapped[Optional[str]] = mapped_column(String(255), nullable=True, default="AI Insight")
    recommendation_text: Mapped[str] = mapped_column("body", Text, nullable=False)

    confidence_score: Mapped[Optional[Decimal]] = mapped_column(Numeric(5, 4), nullable=True)

    analyzed_trade_count: Mapped[int] = mapped_column(Integer, nullable=False, default=0)
    win_rate: Mapped[Optional[Decimal]] = mapped_column(Numeric(7, 4), nullable=True)
    avg_profit_loss: Mapped[Optional[Decimal]] = mapped_column(Numeric(15, 4), nullable=True)
    max_drawdown: Mapped[Optional[Decimal]] = mapped_column(Numeric(15, 4), nullable=True)
    volatility_score: Mapped[Optional[Decimal]] = mapped_column(Numeric(10, 6), nullable=True)

    # Mapped to Laravel's JSON equivalent column
    meta_data: Mapped[Optional[dict]]  = mapped_column("suggested_action", JSON, nullable=True)

    is_active: Mapped[bool] = mapped_column(Boolean, nullable=False, default=True)
    created_at: Mapped[datetime] = mapped_column(DateTime, nullable=False, default=datetime.utcnow)
    updated_at: Mapped[datetime] = mapped_column(DateTime, nullable=False, default=datetime.utcnow, onupdate=datetime.utcnow)
    expires_at: Mapped[Optional[datetime]] = mapped_column(DateTime, nullable=True)

class StakeRecommendation(Base):
    __tablename__ = "stake_recommendations"

    id: Mapped[int] = mapped_column(BigInteger, primary_key=True, autoincrement=True)
    user_id: Mapped[Optional[int]] = mapped_column(BigInteger, nullable=True, index=True)

    recommended_stake: Mapped[Decimal] = mapped_column(Numeric(15, 4), nullable=False)
    base_stake: Mapped[Optional[Decimal]] = mapped_column("current_stake", Numeric(15, 4), nullable=True)

    # Laravel's action column
    action: Mapped[str] = mapped_column(String(50), nullable=False)

    risk_multiplier: Mapped[Optional[Decimal]] = mapped_column("confidence_score", Numeric(8, 4), nullable=True)
    is_active: Mapped[bool] = mapped_column("is_applied", Boolean, nullable=False, default=False)
    reasons: Mapped[Optional[str]] = mapped_column(Text, nullable=True)

    created_at: Mapped[datetime] = mapped_column(DateTime, nullable=False, default=datetime.utcnow)
    updated_at: Mapped[datetime] = mapped_column(DateTime, nullable=False, default=datetime.utcnow, onupdate=datetime.utcnow)

    def __init__(self, **kwargs):
        import json

        # 1. Dynamically calculate the action (increase / reduce / maintain)
        rec_stake = float(kwargs.get("recommended_stake", 0))
        curr_stake = float(kwargs.get("base_stake", 0))

        if rec_stake > curr_stake:
            kwargs["action"] = "increase"
        elif rec_stake < curr_stake:
            kwargs["action"] = "reduce"  # <-- CHANGED THIS FROM 'decrease' TO 'reduce'!
        else:
            kwargs["action"] = "maintain"

        # 2. Intercept unmapped fields
        unmapped_fields = ["asset", "current_win_rate", "current_drawdown", "account_balance_at_time", "model_used"]
        extra_data = {}

        for field in unmapped_fields:
            if field in kwargs:
                val = kwargs.pop(field)
                extra_data[field] = float(val) if isinstance(val, Decimal) else val

        # 3. Store all extra data cleanly as JSON in the 'reasons' column
        if extra_data:
            kwargs["reasons"] = json.dumps(extra_data)

        super().__init__(**kwargs)


class TradingGoal(Base):
    __tablename__ = "trading_goals"

    id: Mapped[int] = mapped_column(BigInteger, primary_key=True, autoincrement=True)
    user_id: Mapped[int] = mapped_column(BigInteger, nullable=False, index=True)
    goal_type: Mapped[str] = mapped_column(String(50), nullable=False)
    target_value: Mapped[Decimal] = mapped_column(Numeric(15, 4), nullable=False)
    asset: Mapped[Optional[str]] = mapped_column(String(50), nullable=True)
    period: Mapped[Optional[str]] = mapped_column(String(20), nullable=True)

    current_value: Mapped[Optional[Decimal]] = mapped_column(Numeric(15, 4), nullable=True)
    is_achieved: Mapped[bool] = mapped_column(Boolean, nullable=False, default=False)
    is_active: Mapped[bool] = mapped_column(Boolean, nullable=False, default=True)

    target_date: Mapped[Optional[datetime]] = mapped_column(DateTime, nullable=True)
    achieved_at: Mapped[Optional[datetime]] = mapped_column(DateTime, nullable=True)
    created_at: Mapped[datetime] = mapped_column(DateTime, nullable=False, default=datetime.utcnow)
    updated_at: Mapped[datetime] = mapped_column(DateTime, nullable=False, default=datetime.utcnow, onupdate=datetime.utcnow)


# =============================================================================
# SESSION CONTEXT MANAGER
# =============================================================================

@asynccontextmanager
async def get_session() -> AsyncGenerator[AsyncSession, None]:
    async with AsyncSessionFactory() as session:
        try:
            yield session
            await session.commit()
        except Exception as exc:
            await session.rollback()
            raise


# =============================================================================
# QUERY HELPERS
# =============================================================================

async def get_trade_by_id(trade_id: int) -> Optional[Trade]:
    from sqlalchemy import select
    async with get_session() as session:
        result = await session.execute(
            select(Trade).where(Trade.id == trade_id)
        )
        return result.scalar_one_or_none()


# 🔥 FIX: Consolidated and Fixed update_trade_status (Sets UI Progress Bar Timestamps correctly)
async def update_trade_status(
    trade_id: int,
    status: str,
    profit_loss: Optional[Decimal] = None,
    failure_reason: Optional[str] = None,
) -> bool:
    VALID_STATUSES = {"pending", "executing", "won", "lost", "tie", "cancelled", "failed"}
    if status not in VALID_STATUSES:
        raise ValueError(f"Invalid trade status '{status}'")

    values: dict = {"status": status, "updated_at": datetime.utcnow()}

    # Crucial for Laravel UI Progress Bar!
    if status == "executing":
        values["executed_at"] = datetime.utcnow()
    elif status in ["won", "lost", "tie", "failed"]:
        values["closed_at"] = datetime.utcnow()

    if profit_loss is not None:
        values["profit_loss"] = profit_loss
    if failure_reason is not None:
        values["failure_reason"] = failure_reason

    async with get_session() as session:
        result = await session.execute(
            update(Trade).where(Trade.id == trade_id).values(**values)
        )
        updated = result.rowcount > 0

    if updated:
        logger.info(f"Trade {trade_id} → status='{status}' pl={profit_loss}")
    else:
        logger.warning(f"update_trade_status: Trade {trade_id} not found.")

    return updated


async def insert_parsed_signal(signal_data: dict) -> ParsedSignal:
    async with get_session() as session:
        signal = ParsedSignal(**signal_data)
        session.add(signal)
        await session.flush()
        await session.refresh(signal)
        return signal


async def insert_trade(trade_data: dict) -> Trade:
    async with get_session() as session:
        trade = Trade(**trade_data)
        session.add(trade)
        await session.flush()
        await session.refresh(trade)
        return trade


async def get_active_goals_for_user(user_id: int) -> list[TradingGoal]:
    from sqlalchemy import select
    async with get_session() as session:
        result = await session.execute(
            select(TradingGoal).where(
                TradingGoal.user_id == user_id,
                TradingGoal.is_active == True,
            )
        )
        return list(result.scalars().all())


async def deactivate_old_recommendations(user_id: int) -> None:
    async with get_session() as session:
        await session.execute(
            update(AiRecommendation)
            .where(
                AiRecommendation.user_id == user_id,
                AiRecommendation.is_active == True,
            )
            .values(is_active=False)
        )


# =============================================================================
# ENGINE LIFECYCLE
# =============================================================================

async def init_db() -> None:
    try:
        async with engine.connect() as conn:
            await conn.execute(text("SELECT 1"))
        logger.success("✅ Database connection pool initialized successfully.")
    except Exception as exc:
        logger.critical(f"❌ FATAL: Cannot connect to database: {exc!r}")
        raise


async def close_db() -> None:
    await engine.dispose()
    logger.info("🔌 Database connection pool closed.")
