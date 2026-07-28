# =============================================================================
# main_listener.py
# Professional Trading Operations Platform - Core Daemon & Redis Router
# =============================================================================

from __future__ import annotations

import asyncio
import json
import os
import signal
import sys
from datetime import datetime
from typing import Any, Literal, Optional

import redis.asyncio as aioredis
from apscheduler.schedulers.asyncio import AsyncIOScheduler
from dotenv import load_dotenv
from loguru import logger
from pydantic import BaseModel, ValidationError, field_validator

from db_manager import close_db, init_db

load_dotenv()

# -----------------------------------------------------------------------------
# Logging Configuration
# -----------------------------------------------------------------------------
logger.remove()
logger.add(
    sys.stdout,
    level="DEBUG",
    format=(
        "<green>{time:YYYY-MM-DD HH:mm:ss.SSS}</green> | "
        "<level>{level: <8}</level> | "
        "<cyan>{name}</cyan>:<cyan>{line}</cyan> | "
        "<level>{message}</level>"
    ),
    colorize=True,
)
logger.add(
    "logs/daemon_{time:YYYY-MM-DD}.log",
    level="INFO",
    rotation="00:00",
    retention="30 days",
    compression="zip",
    format="{time:YYYY-MM-DD HH:mm:ss.SSS} | {level: <8} | {name}:{line} | {message}",
)

# -----------------------------------------------------------------------------
# Redis Configuration
# -----------------------------------------------------------------------------
REDIS_HOST: str = os.getenv("REDIS_HOST", "127.0.0.1")
REDIS_PORT: int = int(os.getenv("REDIS_PORT", "6379"))
REDIS_PASSWORD: Optional[str] = os.getenv("REDIS_PASSWORD", None)
REDIS_DB: int = int(os.getenv("REDIS_DB", "0"))

COMMAND_CHANNEL: str = "trading.commands"
EVENT_CHANNEL: str = "trading.events"

# UPDATED: Added bot_status to state tracking
_internal_state: dict[str, Any] = {
    "base_stake": float(os.getenv("DEFAULT_BASE_STAKE", "1.0")),
    "daemon_started_at": datetime.utcnow().isoformat(),
    "commands_processed": 0,
    "last_command_at": None,
    "bot_status": "running",
}

# =============================================================================
# PYDANTIC PAYLOAD MODELS
# =============================================================================

class BaseCommand(BaseModel):
    command: str

# 🔥 NEW: Verify Account Command
class VerifyAccountCommand(BaseCommand):
    command: Literal["verify_account"]
    account_id: int
    credentials: dict[str, Any] = {}

class StartReplayCommand(BaseCommand):
    command: Literal["start_replay"]
    session_id: int
    strategy_id: Optional[int] = None
    asset: Optional[str] = None
    timeframe: Optional[str] = "1m"
    start_date: Optional[str] = None
    end_date: Optional[str] = None

class ExecuteTradeCommand(BaseCommand):
    command: Literal["execute_trade"]
    trade_id: int
    asset: str
    direction: str
    stake_amount: float
    duration_seconds: int
    trading_account_id: int

    # 🔥 NEW: Accept Strategy settings from Laravel! (Defaults to 0 if disabled)
    martingale_steps: int = 0
    martingale_multiplier: float = 2.0
    current_step: int = 0

    @field_validator("direction")
    @classmethod
    def validate_direction(cls, v: str) -> str:
        allowed = {"call", "put", "buy", "sell"}
        if v.lower() not in allowed:
            raise ValueError(f"direction must be one of {allowed}, got '{v}'")
        return v.lower()

    @field_validator("stake_amount")
    @classmethod
    def validate_stake(cls, v: float) -> float:
        if v <= 0:
            raise ValueError(f"stake_amount must be positive, got {v}")
        return v

class SimulateTradeCommand(BaseCommand):
    command: Literal["simulate_trade"]
    trade_id: int
    asset: str
    direction: str
    stake_amount: float
    duration_seconds: Optional[int] = 60

class SyncAccountCommand(BaseCommand):
    command: Literal["sync_account"]
    account_id: int

class UpdateBaseStakeCommand(BaseCommand):
    command: Literal["update_base_stake"]
    new_stake: float
    user_id: Optional[int] = None

    @field_validator("new_stake")
    @classmethod
    def validate_new_stake(cls, v: float) -> float:
        if v <= 0:
            raise ValueError(f"new_stake must be positive, got {v}")
        return v

class RunMlAnalysisCommand(BaseCommand):
    command: Literal["run_ml_analysis"]
    user_id: Optional[int] = None
    force: bool = True

class ControlCommand(BaseCommand):
    command: Literal["pause", "resume", "emergency_stop"]
    user_id: int
    account_id: Optional[int] = None

COMMAND_MODELS: dict[str, type[BaseCommand]] = {
    "verify_account":    VerifyAccountCommand, # 🔥 Registered new command
    "start_replay":      StartReplayCommand,
    "execute_trade":     ExecuteTradeCommand,
    "simulate_trade":    SimulateTradeCommand,
    "update_base_stake": UpdateBaseStakeCommand,
    "run_ml_analysis":   RunMlAnalysisCommand,
    "sync_account":      SyncAccountCommand,
    "pause":             ControlCommand,
    "resume":            ControlCommand,
    "emergency_stop":    ControlCommand,
}

# =============================================================================
# REDIS CLIENT & PUBLISHER
# =============================================================================

async def create_redis_client() -> aioredis.Redis:
    client = aioredis.Redis(
        host=REDIS_HOST,
        port=REDIS_PORT,
        password=REDIS_PASSWORD,
        db=REDIS_DB,
        decode_responses=True,
        socket_keepalive=True,
        retry_on_timeout=True,
        socket_connect_timeout=10,
    )
    await client.ping()
    logger.success(f"✅ Redis connected → {REDIS_HOST}:{REDIS_PORT} db={REDIS_DB}")
    return client

async def publish_event(redis_client: aioredis.Redis, event_type: str, payload: dict[str, Any]) -> None:
    event = {
        "event": event_type,
        "timestamp": datetime.utcnow().isoformat(),
        "data": payload,
    }
    message = json.dumps(event)
    await redis_client.publish(EVENT_CHANNEL, message)
    logger.debug(f"📤 Published event '{event_type}' → {EVENT_CHANNEL}")

# =============================================================================
# COMMAND HANDLERS
# =============================================================================

# 🔥 NEW: Verify Account Handler
async def handle_verify_account(cmd: VerifyAccountCommand, redis_client: aioredis.Redis) -> None:
    logger.info(f"▶️  Routing VERIFY_ACCOUNT → broker_executor | account_id={cmd.account_id}")
    await publish_event(redis_client, "verify_account_queued", {"account_id": cmd.account_id, "status": "queued"})
    try:
        from broker_executor import verify_account_interactive
        asyncio.create_task(
            verify_account_interactive(
                account_id=cmd.account_id,
                credentials=cmd.credentials,
                redis_client=redis_client
            ),
            name=f"verify_account_{cmd.account_id}"
        )
    except Exception as exc:
        logger.error(f"❌ Failed to spawn verify account task: {exc!r}")

async def handle_start_replay(cmd: StartReplayCommand, redis_client: aioredis.Redis) -> None:
    await publish_event(redis_client, "replay_queued", {"session_id": cmd.session_id, "status": "queued"})
    try:
        from backtester import run_replay
        asyncio.create_task(
            run_replay(
                session_id=cmd.session_id, strategy_id=cmd.strategy_id, asset=cmd.asset,
                timeframe=cmd.timeframe, start_date=cmd.start_date, end_date=cmd.end_date,
                redis_client=redis_client,
            ),
            name=f"replay_session_{cmd.session_id}",
        )
    except Exception as exc:
        logger.error(f"❌ Failed to spawn replay task: {exc!r}")

async def handle_execute_trade(cmd: ExecuteTradeCommand, redis_client: aioredis.Redis) -> None:
    logger.info(
        f"▶️  Routing EXECUTE_TRADE → broker_executor | "
        f"trade_id={cmd.trade_id} asset={cmd.asset} "
        f"direction={cmd.direction} stake={cmd.stake_amount}"
    )
    await publish_event(redis_client, "trade_execution_queued", {
        "trade_id": cmd.trade_id, "asset": cmd.asset, "status": "queued",
    })
    try:
        from broker_executor import execute_trade
        asyncio.create_task(
            execute_trade(
                trade_id=cmd.trade_id,
                asset=cmd.asset,
                direction=cmd.direction,
                stake_amount=cmd.stake_amount,
                duration_seconds=cmd.duration_seconds,
                trading_account_id=cmd.trading_account_id,
                redis_client=redis_client,
                # 🔥 NEW: Pass the Strategy settings!
                current_step=cmd.current_step,
                max_steps=cmd.martingale_steps,
                mtg_multiplier=cmd.martingale_multiplier
            ),
            name=f"execute_trade_{cmd.trade_id}",
        )
    except Exception as exc:
        logger.error(f"❌ Failed to spawn trade execution task: {exc!r}")
        await publish_event(redis_client, "trade_execution_failed", {"trade_id": cmd.trade_id, "error": str(exc)})

async def handle_simulate_trade(cmd: SimulateTradeCommand, redis_client: aioredis.Redis) -> None:
    await publish_event(redis_client, "simulation_queued", {"trade_id": cmd.trade_id, "asset": cmd.asset, "status": "queued"})
    try:
        from simulator import simulate_trade
        asyncio.create_task(
            simulate_trade(
                trade_id=cmd.trade_id, asset=cmd.asset, direction=cmd.direction,
                stake_amount=cmd.stake_amount, duration=cmd.duration_seconds,
                redis_client=redis_client,
            ),
            name=f"simulate_trade_{cmd.trade_id}",
        )
    except Exception as exc:
        logger.error(f"❌ Failed to spawn simulation task: {exc!r}")

async def handle_sync_account(cmd: SyncAccountCommand, redis_client: aioredis.Redis) -> None:
    await publish_event(redis_client, "sync_queued", {"account_id": cmd.account_id, "status": "queued"})
    try:
        from broker_executor import sync_account_balance
        asyncio.create_task(
            sync_account_balance(account_id=cmd.account_id, redis_client=redis_client),
            name=f"sync_account_{cmd.account_id}"
        )
    except Exception as exc:
        logger.error(f"❌ Failed to spawn sync task: {exc!r}")

async def handle_update_base_stake(cmd: UpdateBaseStakeCommand, redis_client: aioredis.Redis) -> None:
    old_stake = _internal_state["base_stake"]
    _internal_state["base_stake"] = cmd.new_stake
    try:
        from db_manager import get_session
        from sqlalchemy import text
        async with get_session() as session:
            await session.execute(
                text(
                    "INSERT INTO settings (`key`, `value`, `updated_at`) "
                    "VALUES ('base_stake', :val, NOW()) "
                    "ON DUPLICATE KEY UPDATE `value` = :val, `updated_at` = NOW()"
                ),
                {"val": str(cmd.new_stake)},
            )
    except Exception as exc:
        logger.warning(f"⚠️  Could not persist base_stake: {exc!r}")

    await publish_event(redis_client, "base_stake_updated", {
        "old_stake": old_stake, "new_stake": cmd.new_stake, "user_id": cmd.user_id, "internal_state_updated": True,
    })

async def handle_run_ml_analysis(cmd: RunMlAnalysisCommand, redis_client: aioredis.Redis) -> None:
    await publish_event(redis_client, "ml_analysis_queued", {"user_id": cmd.user_id})
    try:
        from ml_engine import run_analysis
        asyncio.create_task(
            run_analysis(user_id=cmd.user_id, redis_client=redis_client),
            name=f"ml_analysis_{cmd.user_id}",
        )
    except Exception as exc:
        logger.error(f"❌ Failed to spawn ML analysis task: {exc!r}")

async def handle_control_command(cmd: ControlCommand, redis_client: aioredis.Redis) -> None:
    logger.warning(f"🛑 COMMAND CENTER OVERRIDE: {cmd.command.upper()} for User {cmd.user_id}")

    if cmd.command == "pause":
        _internal_state["bot_status"] = "paused"
    elif cmd.command == "resume":
        _internal_state["bot_status"] = "running"
    elif cmd.command == "emergency_stop":
        _internal_state["bot_status"] = "stopped"

    status_payload = {
        "status": _internal_state["bot_status"],
        "pid": os.getpid(),
        "version": "1.0",
        "last_signal_at": _internal_state["last_command_at"],
        "heartbeat_at": datetime.utcnow().isoformat(),
    }
    await redis_client.setex("bot_status:global", 60, json.dumps(status_payload))
    await publish_event(redis_client, "control_acknowledged", {"command": cmd.command})

COMMAND_HANDLERS = {
    "verify_account":    handle_verify_account, # 🔥 Registered handler
    "start_replay":      handle_start_replay,
    "execute_trade":     handle_execute_trade,
    "simulate_trade":    handle_simulate_trade,
    "update_base_stake": handle_update_base_stake,
    "run_ml_analysis":   handle_run_ml_analysis,
    "sync_account":      handle_sync_account,
    "pause":             handle_control_command,
    "resume":            handle_control_command,
    "emergency_stop":    handle_control_command,
}

# =============================================================================
# MESSAGE DISPATCHER
# =============================================================================

async def dispatch_message(raw_message: str, redis_client: aioredis.Redis) -> None:
    try:
        payload: dict = json.loads(raw_message)
    except Exception as exc:
        logger.error(f"❌ Invalid JSON received: {exc!r}")
        return

    command: str = payload.get("command", "").strip().lower()

    # FIX: Ignore empty commands silently to stop the warning loops!
    if not command:
        return

    model_class = COMMAND_MODELS.get(command)
    handler = COMMAND_HANDLERS.get(command)

    if not model_class or not handler:
        logger.warning(f"⚠️ Unknown command '{command}'")
        return

    try:
        validated_cmd = model_class(**payload)
    except ValidationError as exc:
        logger.error(f"❌ Validation failed for '{command}': {exc.errors()}")
        return

    _internal_state["commands_processed"] += 1
    _internal_state["last_command_at"] = datetime.utcnow().isoformat()

    logger.info(f"✅ Dispatching command '{command}'")
    try:
        await handler(validated_cmd, redis_client)
    except Exception as exc:
        logger.exception(f"💥 Unhandled exception for '{command}': {exc!r}")

# =============================================================================
# SCHEDULER SETUP
# =============================================================================

def setup_scheduler(redis_client: aioredis.Redis) -> AsyncIOScheduler:
    scheduler = AsyncIOScheduler(timezone="UTC")

    async def scheduled_ml_analysis() -> None:
        try:
            from ml_engine import run_analysis_all_users
            await run_analysis_all_users(redis_client=redis_client)
        except Exception as exc:
            logger.error(f"❌ Scheduled ML analysis failed: {exc!r}")

    scheduler.add_job(scheduled_ml_analysis, trigger="interval", hours=6, id="ml_cron")

    async def daemon_heartbeat() -> None:
        status_payload = {
            "status": _internal_state["bot_status"],
            "pid": os.getpid(),
            "version": "1.0",
            "last_signal_at": _internal_state["last_command_at"],
            "heartbeat_at": datetime.utcnow().isoformat(),
        }
        await redis_client.setex("bot_status:global", 60, json.dumps(status_payload))
        await publish_event(redis_client, "daemon_heartbeat", status_payload)

    scheduler.add_job(daemon_heartbeat, trigger="interval", seconds=60, id="heartbeat")
    return scheduler

# =============================================================================
# MAIN LISTENER LOOP
# =============================================================================

async def listen_for_commands(redis_client: aioredis.Redis) -> None:
    while True:
        pubsub = redis_client.pubsub()
        try:
            await pubsub.subscribe(COMMAND_CHANNEL)
            logger.success(f"✅ Listening on '{COMMAND_CHANNEL}' — daemon is ready.")
            async for message in pubsub.listen():
                if message["type"] != "message":
                    continue
                asyncio.create_task(dispatch_message(message["data"], redis_client))
        except Exception as exc:
            logger.warning(f"⚠️ Listener error: {exc!r}")
            await asyncio.sleep(5)

async def main() -> None:
    logger.info("=" * 65)
    logger.info("  🚀 Trading Operations Platform — Python Daemon Starting")
    logger.info("=" * 65)

    shutdown_event = asyncio.Event()
    loop = asyncio.get_running_loop()

    for sig in (signal.SIGINT, signal.SIGTERM):
        loop.add_signal_handler(sig, lambda: shutdown_event.set())

    await init_db()
    redis_client = await create_redis_client()
    scheduler = setup_scheduler(redis_client)
    scheduler.start()

    from telegram_scraper import start_scraper
    scraper = await start_scraper(
        redis_client=redis_client,
        get_base_stake_fn=lambda: _internal_state["base_stake"],
    )

    listener_task = asyncio.create_task(listen_for_commands(redis_client))

    logger.success("✅ All systems go. Daemon is fully operational.")
    await shutdown_event.wait()

    logger.info("🔄 Shutting down gracefully...")
    listener_task.cancel()
    await scraper.stop()
    await redis_client.aclose()
    await close_db()

if __name__ == "__main__":
    os.makedirs("logs", exist_ok=True)
    try:
        asyncio.run(main())
    except KeyboardInterrupt:
        sys.exit(0)
