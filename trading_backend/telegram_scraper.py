# =============================================================================
# telegram_scraper.py
# Professional Trading Operations Platform — Telegram Signal Scraper
# =============================================================================

from __future__ import annotations

import asyncio
import os
import re
from dataclasses import dataclass
from datetime import datetime
from typing import Optional

import redis.asyncio as aioredis
from dotenv import load_dotenv
from loguru import logger
from telethon import TelegramClient, events
from telethon.errors import (
    AuthKeyError,
    FloodWaitError,
    SessionPasswordNeededError,
    UserDeactivatedBanError,
)
from telethon.tl.types import Message

from db_manager import get_session

load_dotenv()

# =============================================================================
# CONFIGURATION
# =============================================================================

TELEGRAM_API_ID: int = int(os.getenv("TELEGRAM_API_ID", "0"))
TELEGRAM_API_HASH: str = os.getenv("TELEGRAM_API_HASH", "")
TELEGRAM_SESSION_NAME: str = os.getenv("TELEGRAM_SESSION_NAME", "trading_scraper")
TELEGRAM_PHONE: str = os.getenv("TELEGRAM_PHONE", "")

MIN_CONFIDENCE_THRESHOLD: float = float(os.getenv("MIN_SIGNAL_CONFIDENCE", "0.60"))
AUTO_CREATE_TRADES: bool = os.getenv("AUTO_CREATE_TRADES", "true").lower() == "true"
AUTO_TRADE_CONFIDENCE_THRESHOLD: float = float(os.getenv("AUTO_TRADE_CONFIDENCE", "0.80"))

DEFAULT_MTG_MULTIPLIER: float = float(os.getenv("MARTINGALE_MULTIPLIER", "2.5"))
SIGNAL_DEDUPLICATION_SECONDS: int = int(os.getenv("SIGNAL_DEDUPLICATION_SECONDS", "300"))

# =============================================================================
# SIGNAL DATA STRUCTURES
# =============================================================================

@dataclass
class ParsedSignalData:
    raw_text: str
    channel_id: str
    channel_name: str
    message_id: int
    asset: Optional[str] = None
    direction: Optional[str] = None
    duration_seconds: Optional[int] = None
    signal_time: Optional[datetime] = None
    confidence_score: float = 0.0
    is_valid: bool = False
    db_id: Optional[int] = None

    target_time_str: Optional[str] = None
    max_martingale_steps: int = 0

    def confidence_pct(self) -> str:
        return f"{self.confidence_score * 100:.1f}%"


# =============================================================================
# ASSET NORMALIZATION MAP
# =============================================================================
ASSET_NORMALIZATION: dict[str, str] = {
    "eurusd": "EUR/USD", "eur/usd": "EUR/USD", "eu": "EUR/USD",
    "gbpusd": "GBP/USD", "gbp/usd": "GBP/USD", "gu": "GBP/USD",
    "usdjpy": "USD/JPY", "usd/jpy": "USD/JPY", "uj": "USD/JPY",
    "audusd": "AUD/USD", "aud/usd": "AUD/USD", "au": "AUD/USD",
    "usdcad": "USD/CAD", "usd/cad": "USD/CAD", "uc": "USD/CAD",
    "usdchf": "USD/CHF", "usd/chf": "USD/CHF",
    "nzdusd": "NZD/USD", "nzd/usd": "NZD/USD",
    "eurgbp": "EUR/GBP", "eur/gbp": "EUR/GBP",
    "eurjpy": "EUR/JPY", "eur/jpy": "EUR/JPY",
    "gbpjpy": "GBP/JPY", "gbp/jpy": "GBP/JPY",
    "audcad": "AUD/CAD", "aud/cad": "AUD/CAD",
    "audnzd": "AUD/NZD", "aud/nzd": "AUD/NZD",
    "cadjpy": "CAD/JPY", "cad/jpy": "CAD/JPY",
    "chfjpy": "CHF/JPY", "chf/jpy": "CHF/JPY",
    "eurchf": "EUR/CHF", "eur/chf": "EUR/CHF",
    "euraud": "EUR/AUD", "eur/aud": "EUR/AUD",
    "eurcad": "EUR/CAD", "eur/cad": "EUR/CAD",
    "eurnzd": "EUR/NZD", "eur/nzd": "EUR/NZD",
    "gbpaud": "GBP/AUD", "gbp/aud": "GBP/AUD",
    "gbpcad": "GBP/CAD", "gbp/cad": "GBP/CAD",
    "gbpchf": "GBP/CHF", "gbp/chf": "GBP/CHF",
    "gbpnzd": "GBP/NZD", "gbp/nzd": "GBP/NZD",
    "nzdcad": "NZD/CAD", "nzd/cad": "NZD/CAD",
    "nzdchf": "NZD/CHF", "nzd/chf": "NZD/CHF",
    "nzdjpy": "NZD/JPY", "nzd/jpy": "NZD/JPY",
    "btcusd": "BTC/USD", "btc/usd": "BTC/USD", "bitcoin": "BTC/USD",
    "btcusdt": "BTC/USDT", "btc/usdt": "BTC/USDT",
    "ethusd": "ETH/USD", "eth/usd": "ETH/USD", "ethereum": "ETH/USD",
    "ethusdt": "ETH/USDT", "eth/usdt": "ETH/USDT",
    "xrpusd": "XRP/USD", "xrp/usd": "XRP/USD",
    "ltcusd": "LTC/USD", "ltc/usd": "LTC/USD",
    "bnbusd": "BNB/USD", "bnb/usd": "BNB/USD",
    "solusd": "SOL/USD", "sol/usd": "SOL/USD",
    "adausd": "ADA/USD", "ada/usd": "ADA/USD",
    "dogeusd": "DOGE/USD", "doge/usd": "DOGE/USD",
}

def normalize_asset(raw: str) -> Optional[str]:
    cleaned = raw.strip().lower().replace(" ", "").replace("-", "")
    normalized = ASSET_NORMALIZATION.get(cleaned)
    if not normalized:
        otc_stripped = re.sub(r"[-_]?otc$", "", cleaned)
        normalized = ASSET_NORMALIZATION.get(otc_stripped)
        if normalized:
            normalized += " (OTC)"
    return normalized

# =============================================================================
# REGEX PATTERN LIBRARY
# =============================================================================
class SignalPatterns:
    FLAGS = re.IGNORECASE | re.MULTILINE

    ASSET = re.compile(
        r"\b(?P<asset>"
        r"(?:EUR|GBP|USD|AUD|NZD|CAD|CHF|JPY|XAU|XAG|WTI|BTC|ETH|XRP|LTC|BNB|SOL|ADA|DOGE|BNB)"
        r"[-_/]?"
        r"(?:EUR|GBP|USD|AUD|NZD|CAD|CHF|JPY|USDT?)"
        r"(?:[-_]?OTC)?"
        r"|gold|silver|oil|crude|bitcoin|ethereum"
        r")\b",
        FLAGS,
    )
    DIRECTION_CALL = re.compile(r"\b(?:call|calls|buy|long|up|bull(?:ish)?|compra|arriba|kaufen)\b|[↑🟢✅📈🔼⬆]", FLAGS)
    DIRECTION_PUT = re.compile(r"\b(?:put|puts|sell|short|down|bear(?:ish)?|venda|abajo|verkaufen)\b|[↓🔴❌📉🔽⬇]", FLAGS)
    DURATION_MINUTES = re.compile(r"\b(?:expir(?:y|ation|e)?[\s:]*)?(?P<minutes>\d{1,3})\s*(?:min(?:utes?|s?)?|m)\b|\bm(?P<tf_minutes>\d{1,3})\b|\btf\s*(?P<tf2>\d{1,3})\b", FLAGS)
    DURATION_SECONDS = re.compile(r"\b(?P<seconds>\d{1,4})\s*(?:sec(?:onds?|s?)?|s)\b", FLAGS)

    QUALITY_MARKERS = re.compile(r"\b(?:strong|high\s*prob(?:ability)?|confirmed|valid|verified|accuracy|martingale|strategy|signal|alert|trade\s*now)\b", FLAGS)
    NOISE_MARKERS = re.compile(r"\b(?:test|testing|demo|joke|lol|haha|meme|advertisement|promo|discount|join\s*now|click\s*here|subscribe|vip\s*group)\b", FLAGS)

# =============================================================================
# SIGNAL PARSER ENGINE
# =============================================================================
class SignalParser:
    def parse(self, raw_text: str, message_metadata: dict) -> ParsedSignalData:
        signal = ParsedSignalData(
            raw_text=raw_text,
            channel_id=str(message_metadata.get("channel_id", "")),
            channel_name=str(message_metadata.get("channel_name", "")),
            message_id=int(message_metadata.get("message_id", 0)),
            signal_time=message_metadata.get("message_datetime"),
        )

        confidence: float = 0.0

        if not raw_text or not raw_text.strip() or len(raw_text.strip()) < 5:
            signal.is_valid = False
            return signal

        text = raw_text.strip()
        text_lower = text.lower()
        if len(text) < 10 or len(text) > 2000:
            confidence -= 0.05

        # 1. Asset Parse
        asset_match = SignalPatterns.ASSET.search(text)
        if asset_match:
            raw_asset = asset_match.group("asset")
            normalized = normalize_asset(raw_asset)
            if normalized:
                signal.asset = normalized
                confidence += 0.35
            else:
                signal.asset = raw_asset.upper()
                confidence += 0.10

        # 2. Direction Parse
        is_call = bool(SignalPatterns.DIRECTION_CALL.search(text))
        is_put = bool(SignalPatterns.DIRECTION_PUT.search(text))

        if is_call and not is_put:
            signal.direction = "buy"
            confidence += 0.35
        elif is_put and not is_call:
            signal.direction = "sell"
            confidence += 0.35
        elif is_call and is_put:
            call_pos = SignalPatterns.DIRECTION_CALL.search(text).start() if SignalPatterns.DIRECTION_CALL.search(text) else 9999
            put_pos = SignalPatterns.DIRECTION_PUT.search(text).start() if SignalPatterns.DIRECTION_PUT.search(text) else 9999
            signal.direction = "buy" if call_pos < put_pos else "sell"
            confidence += 0.15

        # 3. Duration Parse
        duration_seconds: Optional[int] = None
        m_match = SignalPatterns.DURATION_MINUTES.search(text)
        if m_match:
            raw_min = m_match.group("minutes") or m_match.group("tf_minutes") or m_match.group("tf2")
            if raw_min:
                try:
                    duration_seconds = int(raw_min) * 60
                    confidence += 0.15
                except ValueError: pass

        if duration_seconds is None:
            s_match = SignalPatterns.DURATION_SECONDS.search(text)
            if s_match:
                try:
                    duration_seconds = int(s_match.group("seconds"))
                    confidence += 0.10
                except ValueError: pass

        signal.duration_seconds = duration_seconds

        # 4. EXACT ENTRY TIME Parse
        entry_match = re.search(r"(?:entry|start|@)\s*(?:at|:)?\s*(?P<time>\d{1,2}:\d{2}(?::\d{2})?)", text_lower)
        if not entry_match:
            entry_match = re.search(r"(?P<time>\d{1,2}:\d{2}(?::\d{2})?)", text_lower)

        if entry_match:
            signal.target_time_str = entry_match.group("time")
            confidence += 0.15

        # 5. MARTINGALE LEVELS Parse
        mtg_matches = re.findall(r"(\d+)(?:️⃣)?\s*level", text_lower)
        if mtg_matches:
            signal.max_martingale_steps = max([int(m) for m in mtg_matches])
        elif "martingale" in text_lower:
            signal.max_martingale_steps = 1

        if SignalPatterns.QUALITY_MARKERS.findall(text):
            confidence += 0.05
        if SignalPatterns.NOISE_MARKERS.findall(text):
            confidence -= 0.10

        confidence = max(0.0, min(1.0, confidence))
        signal.confidence_score = round(confidence, 4)
        signal.is_valid = (confidence >= MIN_CONFIDENCE_THRESHOLD and signal.asset is not None and signal.direction is not None)

        # 6. PREP MESSAGE BLOCKER
        if not signal.target_time_str:
            if re.search(r"\b(?:prepare|get\s*ready|standby|entry\s*in)\b", text_lower):
                logger.warning(f"🚫 Blocked 'Prep' message for {signal.asset} (Waiting for actual signal...)")
                signal.is_valid = False
                signal.confidence_score = 0.0

        time_log = f" @ {signal.target_time_str}" if signal.target_time_str else ""
        mtg_log = f" | MTG: {signal.max_martingale_steps}" if signal.max_martingale_steps > 0 else ""

        if signal.is_valid:
            logger.info(f"📊 Signal parsed | {signal.asset} {signal.direction.upper()} {signal.duration_seconds}s{time_log}{mtg_log} | conf={signal.confidence_pct()} valid={signal.is_valid}")
        return signal

# =============================================================================
# DATABASE OPERATIONS
# =============================================================================
async def save_signal_to_db(signal: ParsedSignalData) -> Optional[int]:
    from sqlalchemy import text
    from db_manager import get_session
    from datetime import datetime

    async with get_session() as session:
        res = await session.execute(
            text("SELECT id, user_id, strategy_identifier FROM user_telegram_channels WHERE channel_id = :cid AND is_active = 1 LIMIT 1"),
            {"cid": signal.channel_id}
        )
        row = res.fetchone()
        if not row: return None

        utc_id, user_id, strategy_identifier = row

        dup_check = await session.execute(
            text("SELECT id FROM raw_signals WHERE user_id = :uid AND telegram_message_id = :msg_id"),
            {"uid": user_id, "msg_id": str(signal.message_id)}
        )
        if dup_check.scalar_one_or_none(): return None

        res_raw = await session.execute(
            text("""
                INSERT INTO raw_signals
                (user_id, channel_id, telegram_message_id, raw_text, sender_name, source_type, was_parsed, parse_failure_reason, received_at, created_at, updated_at)
                VALUES (:uid, :cid, :msg_id, :rt, :sn, 'telegram', :wp, :pfr, :recv, :cat, :uat)
            """),
            {
                "uid": user_id, "cid": utc_id, "msg_id": str(signal.message_id), "rt": signal.raw_text, "sn": signal.channel_name,
                "wp": signal.is_valid, "pfr": None if signal.is_valid else "Low confidence or missing fields",
                "recv": datetime.utcnow(), "cat": datetime.utcnow(), "uat": datetime.utcnow()
            }
        )
        raw_id = res_raw.lastrowid

        if not signal.is_valid: return None

        res_parsed = await session.execute(
            text("""
                INSERT INTO parsed_signals
                (user_id, raw_signal_id, strategy_identifier, asset, direction, duration_seconds, confidence_score, status, signal_issued_at, created_at, updated_at)
                VALUES (:uid, :rid, :strat, :ast, :dir, :dur, :conf, 'pending', :iss, :cat, :uat)
            """),
            {
                "uid": user_id, "rid": raw_id, "strat": strategy_identifier or "telegram_vip", "ast": signal.asset,
                "dir": signal.direction, "dur": signal.duration_seconds or 60, "conf": signal.confidence_score,
                "iss": signal.signal_time or datetime.utcnow(), "cat": datetime.utcnow(), "uat": datetime.utcnow(),
            }
        )
        signal.db_id = res_parsed.lastrowid
        return signal.db_id

async def auto_create_trade_from_signal(signal: ParsedSignalData, base_stake: float, broker_account_id: int) -> Optional[int]:
    from sqlalchemy import text
    from db_manager import get_session
    from datetime import datetime

    if not signal.db_id: return None

    async with get_session() as session:
        res = await session.execute(text("SELECT user_id FROM parsed_signals WHERE id = :id"), {"id": signal.db_id})
        user_id = res.scalar()
        if not user_id: return None

        res_trade = await session.execute(text("""
            INSERT INTO trades
            (user_id, trading_account_id, parsed_signal_id, asset, direction, duration_seconds, stake_amount, status, created_at, updated_at)
            VALUES (:uid, :acc_id, :ps_id, :ast, :dir, :dur, :stake, 'pending', :cat, :uat)
        """), {
            "uid": user_id, "acc_id": broker_account_id, "ps_id": signal.db_id, "ast": signal.asset,
            "dir": signal.direction, "dur": signal.duration_seconds or 60, "stake": base_stake,
            "cat": datetime.utcnow(), "uat": datetime.utcnow()
        })
        return res_trade.lastrowid

async def mark_signal_executed(parsed_signal_id: int) -> None:
    from sqlalchemy import text
    from db_manager import get_session
    async with get_session() as session:
        await session.execute(
            text("UPDATE parsed_signals SET status = 'executed' WHERE id = :id"),
            {"id": parsed_signal_id}
        )

# =============================================================================
# CHANNEL LOADER
# =============================================================================
async def load_monitored_channels() -> list[str | int]:
    from sqlalchemy import text
    channels: list[str | int] = []
    try:
        async with get_session() as session:
            result = await session.execute(text("SELECT channel_id FROM user_telegram_channels WHERE is_active = 1 ORDER BY id ASC"))
            for row in result.fetchall():
                identifier = row[0].strip()
                if identifier.lstrip("-").isdigit():
                    channels.append(int(identifier))
                else:
                    channels.append(identifier)
        if not channels: raise ValueError("No active channels in DB")
    except Exception:
        env_channels = os.getenv("TELEGRAM_CHANNELS", "")
        for ch in env_channels.split(","):
            ch = ch.strip()
            if ch.lstrip("-").isdigit(): channels.append(int(ch))
            elif ch: channels.append(ch)
    return channels

# =============================================================================
# TELETHON CLIENT MANAGER
# =============================================================================
class TelegramScraper:
    def __init__(self, redis_client: aioredis.Redis, get_base_stake_fn) -> None:
        self.redis_client = redis_client
        self.get_base_stake = get_base_stake_fn
        self.parser = SignalParser()
        self.client: Optional[TelegramClient] = None
        self._running = False
        self._monitored_channels: list[str | int] = []

    async def start(self) -> None:
        if not TELEGRAM_API_ID or not TELEGRAM_API_HASH: return
        self.client = TelegramClient(TELEGRAM_SESSION_NAME, TELEGRAM_API_ID, TELEGRAM_API_HASH)
        try:
            await self.client.start(phone=TELEGRAM_PHONE or None)
            me = await self.client.get_me()
            logger.success(f"✅ Telegram authenticated as: {me.first_name} (@{me.username})")
        except Exception as exc:
            logger.critical(f"❌ Failed to start Telegram client: {exc!r}")
            return

        self._monitored_channels = await load_monitored_channels()
        self.client.add_event_handler(self._on_new_message, events.NewMessage(chats=self._monitored_channels or None))
        self._running = True

        try:
            from main_listener import publish_event
            await publish_event(self.redis_client, "scraper_started", {"channel_count": len(self._monitored_channels)})
        except ImportError:
            pass

    async def stop(self) -> None:
        self._running = False
        if self.client and self.client.is_connected():
            await self.client.disconnect()

    async def _on_new_message(self, event: events.NewMessage.Event) -> None:
        try:
            message: Message = event.message
            raw_text: str = message.text or message.message or ""
            if not raw_text.strip(): return

            chat = await event.get_chat()
            channel_id = str(event.chat_id)
            channel_name = getattr(chat, "title", "") or getattr(chat, "username", "") or channel_id

            logger.info(f"📩 RAW MSG from [{channel_name} ({channel_id})]: {raw_text[:100]}...")

            metadata = {"channel_id": channel_id, "channel_name": channel_name, "message_id": message.id, "message_datetime": message.date}

            signal = self.parser.parse(raw_text, metadata)

            if not signal.is_valid:
                logger.warning(f"⚠️ Signal rejected by parser (Invalid Format): {raw_text[:50]}...")
            else:
                # 🛡️ SMART ANTI-DUPLICATE REDIS LOCK
                time_key = signal.target_time_str or "immediate"
                dedup_key = f"signal_lock:{signal.asset}:{signal.direction}:{signal.duration_seconds}:{time_key}"

                lock_acquired = await self.redis_client.set(
                    dedup_key,
                    "locked",
                    nx=True,
                    ex=SIGNAL_DEDUPLICATION_SECONDS
                )

                if not lock_acquired:
                    logger.warning(f"🚫 Duplicate Blocked: {signal.asset} {signal.direction.upper()} @ {time_key}")
                    return

            db_id = await save_signal_to_db(signal)
            if db_id is None: return

            try:
                from main_listener import publish_event
                await publish_event(self.redis_client, "signal_received", {
                    "signal_id": db_id, "asset": signal.asset, "direction": signal.direction,
                    "duration_seconds": signal.duration_seconds, "confidence": signal.confidence_score,
                    "is_valid": signal.is_valid, "channel": channel_name, "raw_text": raw_text[:500],
                })
            except ImportError:
                pass

            # ── 🚀 Auto Execute ──────────────────────────────────────────
            if AUTO_CREATE_TRADES and signal.is_valid and signal.confidence_score >= AUTO_TRADE_CONFIDENCE_THRESHOLD:
                from sqlalchemy import text
                from db_manager import get_session

                async with get_session() as session:
                    res = await session.execute(
                        text("""
                            SELECT s.trading_account_id
                            FROM user_telegram_channels utc
                            JOIN strategies s ON utc.strategy_id = s.id
                            WHERE utc.channel_id = :cid AND utc.is_active = 1
                            LIMIT 1
                        """),
                        {"cid": channel_id}
                    )
                    broker_account_id = res.scalar()

                if not broker_account_id:
                    logger.warning(f"⚠️ No active Strategy linked to {channel_name}. Signal saved but skipped execution.")
                    return

                current_stake = self.get_base_stake()
                trade_id = await auto_create_trade_from_signal(signal, current_stake, broker_account_id)

                if trade_id:
                    await mark_signal_executed(db_id)
                    from broker_executor import execute_trade

                    logger.success(f"🔥 AUTO-TRADE ENGAGED! Executing Trade #{trade_id} on Account #{broker_account_id}")

                    asyncio.create_task(
                        execute_trade(
                            trade_id=trade_id,
                            asset=signal.asset,
                            direction=signal.direction,
                            stake_amount=current_stake,
                            duration_seconds=signal.duration_seconds or 300,
                            trading_account_id=broker_account_id,
                            redis_client=self.redis_client,
                            current_step=0,
                            max_steps=signal.max_martingale_steps,
                            mtg_multiplier=DEFAULT_MTG_MULTIPLIER,
                            target_time_str=signal.target_time_str
                        ),
                        name=f"auto_execute_{trade_id}"
                    )

        except Exception as exc:
            logger.exception(f"💥 Unhandled error in _on_new_message: {exc!r}")

async def start_scraper(redis_client: aioredis.Redis, get_base_stake_fn) -> TelegramScraper:
    scraper = TelegramScraper(redis_client=redis_client, get_base_stake_fn=get_base_stake_fn)
    await scraper.start()
    return scraper

# =============================================================================
# EXECUTION ENTRY POINT - RUN BOTH SYSTEMS TOGETHER
# =============================================================================
if __name__ == "__main__":
    async def main():
        logger.info("🚀 Booting Integrated Telegram Scraper & PO Executor...")

        # 1. Start Redis
        redis_url = os.getenv("REDIS_URL", "redis://localhost")
        redis_client = await aioredis.from_url(redis_url)

        # 2. Pocket Option browser initializes per trading account during execution.
        # Multi-account production mode: account_id is provided when a trade is triggered.
        from broker_executor import POBrowserManager
        browser_mgr = POBrowserManager.get_instance()

        logger.info("✅ Pocket Option Browser Manager Ready (lazy initialization mode).")

        # 3. Start Telegram Scraper
        def get_base_stake():
            return float(os.getenv("DEFAULT_STAKE_AMOUNT", "10.0"))

        scraper = await start_scraper(redis_client, get_base_stake)

        logger.info("🟢 Fully Armed: Listening to Telegram & Waiting to Trade...")
        try:
            await scraper.client.run_until_disconnected()
        except KeyboardInterrupt:
            logger.info("🛑 Shutting down system...")
        finally:
            await browser_mgr.close()
            await redis_client.close()

    asyncio.run(main())
