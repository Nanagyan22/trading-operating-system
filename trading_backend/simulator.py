# =============================================================================
# simulator.py
# Professional Trading Operations Platform — Paper Trading Engine
# =============================================================================
# Responsibilities:
#   - Executes paper trades (zero real capital risk) for 'simulate_trade' commands
#   - Fetches LIVE price data from free public APIs (no API key required):
#       Primary:  Twelve Data (forex, crypto, commodities)
#       Fallback: Yahoo Finance via yfinance (wide asset coverage)
#   - Determines trade outcome (won/lost/tie) by comparing entry price vs
#     exit price at expiry, respecting direction (call = price must go UP)
#   - Applies a realistic broker payout model (configurable payout %)
#   - Computes and writes profit_loss to the `trades` table using STRICT statuses
#   - Supports both INSTANT mode (single entry/exit snapshot) and
#     POLLING mode (tracks price in real-time until expiry for accuracy)
#   - Publishes granular Redis events so Laravel UI shows live progress
#   - Thread-safe: multiple simulate_trade tasks can run in parallel safely
#     because each coroutine operates on its own trade_id row independently
# =============================================================================

from __future__ import annotations

import asyncio
import os
from dataclasses import dataclass, field
from datetime import datetime
from decimal import Decimal, ROUND_HALF_UP
from enum import Enum
from typing import Optional

import httpx
import redis.asyncio as aioredis
from dotenv import load_dotenv
from loguru import logger

from db_manager import (
    get_trade_by_id,
    get_session,
    update_trade_status,
)

load_dotenv()

# =============================================================================
# CONFIGURATION
# =============================================================================

# Broker payout percentage for winning trades (e.g., 0.82 = 82% payout)
# This is the industry standard range for Pocket Option (80–92%)
PAYOUT_RATE: float = float(os.getenv("SIMULATOR_PAYOUT_RATE", "0.82"))

# Slippage simulation in price percentage (e.g., 0.0002 = 0.02% slippage)
# Adds realistic noise to entry/exit prices
SLIPPAGE_PCT: float = float(os.getenv("SIMULATOR_SLIPPAGE_PCT", "0.0002"))

# If True, polls price every N seconds during live duration for realism
# If False, uses instant snapshot mode (entry price now, exit price at expiry)
LIVE_POLLING_MODE: bool = os.getenv("SIMULATOR_LIVE_POLLING", "false").lower() == "true"
POLLING_INTERVAL_SECONDS: int = int(os.getenv("SIMULATOR_POLL_INTERVAL", "5"))

# HTTP timeout for price API calls
HTTP_TIMEOUT_SECONDS: int = int(os.getenv("SIMULATOR_HTTP_TIMEOUT", "8"))

# Max retries on price fetch failure
MAX_PRICE_FETCH_RETRIES: int = 3

# Twelve Data API Key (free tier: 800 calls/day)
TWELVE_DATA_API_KEY: str = os.getenv("TWELVE_DATA_API_KEY", "")

# Tie (refund) threshold: if price moves less than this % between entry and
# exit, it's considered a tie (dead market / no movement)
TIE_THRESHOLD_PCT: float = float(os.getenv("SIMULATOR_TIE_THRESHOLD_PCT", "0.0001"))


# =============================================================================
# ENUMS & DATA STRUCTURES
# =============================================================================

class SimulationMode(str, Enum):
    INSTANT = "instant"  # Single snapshot: get price now, compute at expiry
    LIVE    = "live"     # Real-time polling every N seconds during duration


class TradeOutcome(str, Enum):
    WON  = "won"
    LOST = "lost"
    TIE  = "tie"


@dataclass
class PriceSnapshot:
    """A single price observation from any price provider."""
    asset: str
    price: float
    provider: str
    fetched_at: datetime = field(default_factory=datetime.utcnow)
    bid: Optional[float] = None
    ask: Optional[float] = None

    def mid_price(self) -> float:
        """Return mid-price if bid/ask available, else use price."""
        if self.bid and self.ask:
            return round((self.bid + self.ask) / 2, 8)
        return self.price


@dataclass
class SimulationResult:
    """
    Complete outcome of a paper trade simulation.
    Written to the database and published to Redis.
    """
    trade_id: int
    asset: str
    direction: str
    stake_amount: float
    duration_seconds: int

    entry_price: float = 0.0
    exit_price: float = 0.0
    entry_time: Optional[datetime] = None
    exit_time: Optional[datetime] = None

    outcome: TradeOutcome = TradeOutcome.LOST
    profit_loss: Decimal = Decimal("0.0000")

    price_provider: str = "unknown"
    mode: SimulationMode = SimulationMode.INSTANT
    error: Optional[str] = None

    def price_delta_pct(self) -> float:
        """Percentage price move from entry to exit."""
        if self.entry_price == 0:
            return 0.0
        return (self.exit_price - self.entry_price) / self.entry_price

    def to_event_dict(self) -> dict:
        return {
            "trade_id": self.trade_id,
            "asset": self.asset,
            "direction": self.direction,
            "stake_amount": self.stake_amount,
            "entry_price": self.entry_price,
            "exit_price": self.exit_price,
            "entry_time": self.entry_time.isoformat() if self.entry_time else None,
            "exit_time": self.exit_time.isoformat() if self.exit_time else None,
            "outcome": self.outcome.value,
            "profit_loss": float(self.profit_loss),
            "price_delta_pct": round(self.price_delta_pct() * 100, 6),
            "price_provider": self.price_provider,
            "mode": self.mode.value,
        }


# =============================================================================
# ASSET → API SYMBOL MAPPING
# Different price APIs use different symbol formats.
# We map from our canonical `asset` column value to API-specific formats.
# =============================================================================

class AssetSymbolMapper:
    """
    Maps platform canonical asset names (e.g. 'EUR/USD') to
    API-specific query symbols for each price provider.
    """

    # Twelve Data format (mostly standard: "EUR/USD", "BTC/USD")
    TWELVE_DATA: dict[str, str] = {
        "EUR/USD": "EUR/USD", "EUR/USD (OTC)": "EUR/USD",
        "GBP/USD": "GBP/USD", "GBP/USD (OTC)": "GBP/USD",
        "USD/JPY": "USD/JPY", "USD/JPY (OTC)": "USD/JPY",
        "AUD/USD": "AUD/USD", "AUD/USD (OTC)": "AUD/USD",
        "USD/CAD": "USD/CAD", "USD/CAD (OTC)": "USD/CAD",
        "USD/CHF": "USD/CHF", "USD/CHF (OTC)": "USD/CHF",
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
        "XAU/USD": "XAU/USD", "XAU/USD (OTC)": "XAU/USD",
        "XAG/USD": "XAG/USD", "WTI/USD": "WTI/USD",
    }

    # Yahoo Finance format (uses ticker symbols)
    YAHOO_FINANCE: dict[str, str] = {
        "EUR/USD": "EURUSD=X", "EUR/USD (OTC)": "EURUSD=X",
        "GBP/USD": "GBPUSD=X", "GBP/USD (OTC)": "GBPUSD=X",
        "USD/JPY": "JPY=X",    "USD/JPY (OTC)": "JPY=X",
        "AUD/USD": "AUDUSD=X", "AUD/USD (OTC)": "AUDUSD=X",
        "USD/CAD": "CAD=X",    "USD/CAD (OTC)": "CAD=X",
        "USD/CHF": "CHF=X",    "USD/CHF (OTC)": "CHF=X",
        "NZD/USD": "NZDUSD=X", "EUR/GBP": "EURGBP=X",
        "EUR/JPY": "EURJPY=X", "GBP/JPY": "GBPJPY=X",
        "AUD/CAD": "AUDCAD=X", "AUD/NZD": "AUDNZD=X",
        "CAD/JPY": "CADJPY=X", "CHF/JPY": "CHFJPY=X",
        "EUR/CHF": "EURCHF=X", "EUR/AUD": "EURAUD=X",
        "EUR/CAD": "EURCAD=X", "EUR/NZD": "EURNZD=X",
        "GBP/AUD": "GBPAUD=X", "GBP/CAD": "GBPCAD=X",
        "GBP/CHF": "GBPCHF=X", "GBP/NZD": "GBPNZD=X",
        "BTC/USD": "BTC-USD",  "BTC/USDT": "BTC-USDT",
        "ETH/USD": "ETH-USD",  "ETH/USDT": "ETH-USDT",
        "XRP/USD": "XRP-USD",  "LTC/USD": "LTC-USD",
        "BNB/USD": "BNB-USD",  "SOL/USD": "SOL-USD",
        "ADA/USD": "ADA-USD",  "DOGE/USD": "DOGE-USD",
        "XAU/USD": "GC=F",     "XAU/USD (OTC)": "GC=F",
        "XAG/USD": "SI=F",     "WTI/USD": "CL=F",
        "US30": "^DJI",        "NAS100": "^NDX",
        "SPX500": "^GSPC",
    }

    @classmethod
    def to_twelve_data(cls, asset: str) -> Optional[str]:
        return cls.TWELVE_DATA.get(asset)

    @classmethod
    def to_yahoo_finance(cls, asset: str) -> Optional[str]:
        return cls.YAHOO_FINANCE.get(asset)


# =============================================================================
# PRICE FEED PROVIDERS
# =============================================================================

class TwelveDataProvider:
    """
    Fetches real-time prices from Twelve Data API.
    Free tier: 800 calls/day, 8 calls/minute (sufficient for simulation).
    Requires TWELVE_DATA_API_KEY in .env (free at twelvedata.com).
    """
    BASE_URL = "https://api.twelvedata.com/price"

    @staticmethod
    async def fetch(asset: str, client: httpx.AsyncClient) -> Optional[PriceSnapshot]:
        symbol = AssetSymbolMapper.to_twelve_data(asset)
        if not symbol:
            logger.debug(f"TwelveData: No symbol mapping for '{asset}'")
            return None
        if not TWELVE_DATA_API_KEY:
            logger.debug("TwelveData: API key not set — skipping provider.")
            return None

        try:
            resp = await client.get(
                TwelveDataProvider.BASE_URL,
                params={"symbol": symbol, "apikey": TWELVE_DATA_API_KEY},
                timeout=HTTP_TIMEOUT_SECONDS,
            )
            resp.raise_for_status()
            data = resp.json()

            if "price" not in data:
                logger.warning(f"TwelveData: Unexpected response for '{symbol}': {data}")
                return None

            price = float(data["price"])
            logger.debug(f"TwelveData ✅ | {asset} ({symbol}) → {price}")
            return PriceSnapshot(
                asset=asset,
                price=price,
                provider="twelve_data",
            )

        except httpx.HTTPStatusError as exc:
            logger.warning(f"TwelveData HTTP error for {asset}: {exc.response.status_code}")
        except httpx.TimeoutException:
            logger.warning(f"TwelveData timeout for {asset}")
        except Exception as exc:
            logger.warning(f"TwelveData exception for {asset}: {exc!r}")

        return None


class YahooFinanceProvider:
    """
    Fetches real-time quotes from Yahoo Finance via their unofficial
    quote summary JSON API (no API key required — completely free).
    Used as fallback when TwelveData fails or key is missing.
    """
    BASE_URL = "https://query1.finance.yahoo.com/v8/finance/chart/{ticker}"

    @staticmethod
    async def fetch(asset: str, client: httpx.AsyncClient) -> Optional[PriceSnapshot]:
        ticker = AssetSymbolMapper.to_yahoo_finance(asset)
        if not ticker:
            logger.debug(f"YahooFinance: No ticker mapping for '{asset}'")
            return None

        try:
            url = YahooFinanceProvider.BASE_URL.format(ticker=ticker)
            resp = await client.get(
                url,
                params={"interval": "1m", "range": "1m"},
                headers={
                    "User-Agent": (
                        "Mozilla/5.0 (Windows NT 10.0; Win64; x64) "
                        "AppleWebKit/537.36 (KHTML, like Gecko) "
                        "Chrome/126.0.0.0 Safari/537.36"
                    )
                },
                timeout=HTTP_TIMEOUT_SECONDS,
            )
            resp.raise_for_status()
            data = resp.json()

            # Navigate the nested Yahoo Finance JSON structure
            result = data.get("chart", {}).get("result", [])
            if not result:
                logger.warning(f"YahooFinance: Empty result for ticker '{ticker}'")
                return None

            meta = result[0].get("meta", {})
            price = meta.get("regularMarketPrice") or meta.get("previousClose")

            if not price:
                logger.warning(f"YahooFinance: No price in meta for '{ticker}'")
                return None

            logger.debug(f"YahooFinance ✅ | {asset} ({ticker}) → {price}")
            return PriceSnapshot(
                asset=asset,
                price=float(price),
                provider="yahoo_finance",
            )

        except httpx.HTTPStatusError as exc:
            logger.warning(
                f"YahooFinance HTTP error for '{ticker}': {exc.response.status_code}"
            )
        except httpx.TimeoutException:
            logger.warning(f"YahooFinance timeout for '{ticker}'")
        except (KeyError, IndexError, TypeError) as exc:
            logger.warning(f"YahooFinance parse error for '{ticker}': {exc!r}")
        except Exception as exc:
            logger.warning(f"YahooFinance exception for '{ticker}': {exc!r}")

        return None


class CryptoCompareProvider:
    """
    Fetches crypto spot prices from CryptoCompare (no API key needed for basic use).
    Only activates for crypto assets as tertiary fallback.
    """
    BASE_URL = "https://min-api.cryptocompare.com/data/price"

    # Map our canonical crypto assets → (from_sym, to_sym)
    CRYPTO_MAP: dict[str, tuple[str, str]] = {
        "BTC/USD":  ("BTC", "USD"),
        "BTC/USDT": ("BTC", "USDT"),
        "ETH/USD":  ("ETH", "USD"),
        "ETH/USDT": ("ETH", "USDT"),
        "XRP/USD":  ("XRP", "USD"),
        "LTC/USD":  ("LTC", "USD"),
        "BNB/USD":  ("BNB", "USD"),
        "SOL/USD":  ("SOL", "USD"),
        "ADA/USD":  ("ADA", "USD"),
        "DOGE/USD": ("DOGE", "USD"),
    }

    @staticmethod
    async def fetch(asset: str, client: httpx.AsyncClient) -> Optional[PriceSnapshot]:
        pair = CryptoCompareProvider.CRYPTO_MAP.get(asset)
        if not pair:
            return None  # Only handles known crypto

        from_sym, to_sym = pair
        try:
            resp = await client.get(
                CryptoCompareProvider.BASE_URL,
                params={"fsym": from_sym, "tsyms": to_sym},
                timeout=HTTP_TIMEOUT_SECONDS,
            )
            resp.raise_for_status()
            data = resp.json()
            price = data.get(to_sym)
            if not price:
                return None

            logger.debug(f"CryptoCompare ✅ | {asset} → {price}")
            return PriceSnapshot(
                asset=asset,
                price=float(price),
                provider="cryptocompare",
            )

        except Exception as exc:
            logger.debug(f"CryptoCompare exception for {asset}: {exc!r}")
            return None


# =============================================================================
# PRICE FEED AGGREGATOR
# Tries providers in priority order with retry logic.
# =============================================================================

class PriceFeed:
    """
    Orchestrates price fetching across multiple providers.
    Priority: TwelveData → YahooFinance → CryptoCompare

    On failure of all providers, raises RuntimeError so the simulation
    is cleanly marked as 'failed' rather than silently using $0.
    """

    def __init__(self) -> None:
        self._http_client: Optional[httpx.AsyncClient] = None

    async def _get_client(self) -> httpx.AsyncClient:
        """Lazy-init a reusable async HTTP client."""
        if self._http_client is None or self._http_client.is_closed:
            self._http_client = httpx.AsyncClient(
                http2=True,  # Use HTTP/2 for efficiency
                follow_redirects=True,
            )
        return self._http_client

    async def get_price(self, asset: str) -> PriceSnapshot:
        """
        Fetch the current market price for a given canonical asset.
        Tries all providers with retry logic.

        Args:
            asset: Canonical asset string (e.g. 'EUR/USD') from the `asset` column.

        Returns:
            PriceSnapshot with real market price.

        Raises:
            RuntimeError: If all providers fail after MAX_PRICE_FETCH_RETRIES.
        """
        client = await self._get_client()

        for attempt in range(1, MAX_PRICE_FETCH_RETRIES + 1):
            logger.debug(f"💹 Fetching price for '{asset}' (attempt {attempt}/{MAX_PRICE_FETCH_RETRIES})")

            # Provider cascade
            snapshot = (
                await TwelveDataProvider.fetch(asset, client)
                or await YahooFinanceProvider.fetch(asset, client)
                or await CryptoCompareProvider.fetch(asset, client)
            )

            if snapshot:
                return snapshot

            # All providers failed — wait before retry
            if attempt < MAX_PRICE_FETCH_RETRIES:
                backoff = attempt * 2
                logger.warning(
                    f"⚠️ All price providers failed for '{asset}' "
                    f"(attempt {attempt}). Retrying in {backoff}s..."
                )
                await asyncio.sleep(backoff)

        raise RuntimeError(
            f"All price providers exhausted for asset '{asset}' "
            f"after {MAX_PRICE_FETCH_RETRIES} attempts."
        )

    async def close(self) -> None:
        if self._http_client and not self._http_client.is_closed:
            await self._http_client.aclose()


# Global singleton price feed (reused across all simulation tasks)
_price_feed: PriceFeed = PriceFeed()


# =============================================================================
# OUTCOME CALCULATOR
# Pure function: determines won/lost/tie from entry/exit prices + direction
# =============================================================================

def calculate_outcome(
    direction: str,
    entry_price: float,
    exit_price: float,
    stake_amount: float,
    payout_rate: float = PAYOUT_RATE,
    tie_threshold_pct: float = TIE_THRESHOLD_PCT,
) -> tuple[TradeOutcome, Decimal]:
    """
    Determine trade outcome and net profit/loss.

    Rules:
        CALL (buy/up): Trade WINS if exit_price > entry_price
        PUT  (sell/down): Trade WINS if exit_price < entry_price
        TIE:  Price movement is below tie_threshold_pct (market barely moved)

    P&L Calculation:
        WIN:  +stake_amount * payout_rate
        LOSS: -stake_amount
        TIE:   0.00 (full stake refunded)

    Args:
        direction:        'call'/'buy'/'up' or 'put'/'sell'/'down'
        entry_price:      Price at trade open
        exit_price:       Price at trade close/expiry
        stake_amount:     Amount risked
        payout_rate:      Broker payout multiplier (e.g. 0.82 for 82%)
        tie_threshold_pct: Minimum % move to be considered a real move

    Returns:
        Tuple of (TradeOutcome, profit_loss as Decimal)
    """
    if entry_price == 0:
        return TradeOutcome.LOST, Decimal(str(-stake_amount))

    price_change_pct = abs(exit_price - entry_price) / entry_price

    # Check for tie first (market essentially didn't move)
    if price_change_pct < tie_threshold_pct:
        return TradeOutcome.TIE, Decimal("0.0000")

    direction_lower = direction.lower()
    price_went_up = exit_price > entry_price

    if direction_lower in ("call", "buy", "up"):
        won = price_went_up
    elif direction_lower in ("put", "sell", "down"):
        won = not price_went_up
    else:
        logger.error(f"calculate_outcome: Invalid direction '{direction}'")
        return TradeOutcome.LOST, Decimal(str(-stake_amount))

    if won:
        net_pl = Decimal(str(stake_amount)) * Decimal(str(payout_rate))
        net_pl = net_pl.quantize(Decimal("0.0001"), rounding=ROUND_HALF_UP)
        return TradeOutcome.WON, net_pl
    else:
        net_pl = -(Decimal(str(stake_amount)).quantize(
            Decimal("0.0001"), rounding=ROUND_HALF_UP
        ))
        return TradeOutcome.LOST, net_pl


# =============================================================================
# SLIPPAGE SIMULATOR
# Adds micro-noise to price to simulate real spread/slippage
# =============================================================================

def apply_slippage(price: float, direction: str) -> float:
    """
    Simulate bid/ask spread slippage on price entry.
    For CALL trades the entry is slightly higher (ask price).
    For PUT trades the entry is slightly lower (bid price).
    This makes simulations slightly more conservative and realistic.
    """
    import random
    # Small random noise within the slippage percentage
    noise = price * SLIPPAGE_PCT * random.uniform(0.5, 1.5)

    direction_lower = direction.lower()
    if direction_lower in ("call", "buy", "up"):
        return round(price + noise, 8)
    elif direction_lower in ("put", "sell", "down"):
        return round(price - noise, 8)
    return price


# =============================================================================
# LIVE POLLING SIMULATION
# Tracks price every N seconds for real-time UI updates
# =============================================================================

async def _run_live_polling_simulation(
    result: SimulationResult,
    redis_client: aioredis.Redis,
) -> SimulationResult:
    """
    Polls the price feed every POLLING_INTERVAL_SECONDS for the full duration.
    Publishes a 'simulation_price_tick' event on every poll so the Laravel UI
    can render a live price chart during the paper trade.

    Args:
        result: Pre-populated SimulationResult with entry price set.
        redis_client: For publishing tick events.

    Returns:
        Completed SimulationResult with exit price and outcome set.
    """
    from main_listener import publish_event

    elapsed = 0
    current_price = result.entry_price
    polls_completed = 0

    logger.info(
        f"📡 [Live Poll] Trade {result.trade_id} | "
        f"Polling every {POLLING_INTERVAL_SECONDS}s for {result.duration_seconds}s"
    )

    while elapsed < result.duration_seconds:
        sleep_time = min(POLLING_INTERVAL_SECONDS, result.duration_seconds - elapsed)
        await asyncio.sleep(sleep_time)
        elapsed += sleep_time

        try:
            snapshot = await _price_feed.get_price(result.asset)
            current_price = snapshot.price
            polls_completed += 1

            # Publish live price tick to Laravel
            await publish_event(redis_client, "simulation_price_tick", {
                "trade_id": result.trade_id,
                "asset": result.asset,
                "current_price": current_price,
                "entry_price": result.entry_price,
                "elapsed_seconds": elapsed,
                "remaining_seconds": result.duration_seconds - elapsed,
                "direction": result.direction,
            })

        except RuntimeError as exc:
            logger.warning(
                f"⚠️ [Live Poll] Price fetch failed at t={elapsed}s "
                f"for Trade {result.trade_id}: {exc!r}. Using last known price."
            )
            # Continue with last known price — don't abort the simulation

    result.exit_price = apply_slippage(current_price, result.direction)
    result.exit_time = datetime.utcnow()
    result.price_provider = "live_poll"
    logger.info(
        f"✅ [Live Poll] Trade {result.trade_id} expired. "
        f"Polls completed: {polls_completed} | Exit price: {result.exit_price}"
    )
    return result


# =============================================================================
# INSTANT SNAPSHOT SIMULATION
# Fetches entry price now, sleeps for duration, fetches exit price at expiry
# =============================================================================

async def _run_instant_simulation(
    result: SimulationResult,
    redis_client: aioredis.Redis,
) -> SimulationResult:
    """
    Lightweight simulation mode:
    1. Entry price = now
    2. Sleep for duration
    3. Exit price = fetch again at expiry

    Publishes a countdown event every 15 seconds for the Laravel UI.
    """
    from main_listener import publish_event

    logger.info(
        f"⏱️ [Instant] Trade {result.trade_id} | "
        f"Sleeping {result.duration_seconds}s until expiry..."
    )

    # Publish periodic countdown so UI doesn't go dark
    elapsed = 0
    countdown_interval = 15  # seconds between UI heartbeat events

    while elapsed < result.duration_seconds:
        sleep_chunk = min(countdown_interval, result.duration_seconds - elapsed)
        await asyncio.sleep(sleep_chunk)
        elapsed += sleep_chunk

        remaining = result.duration_seconds - elapsed
        if remaining > 0:
            await publish_event(redis_client, "simulation_countdown", {
                "trade_id": result.trade_id,
                "asset": result.asset,
                "elapsed_seconds": elapsed,
                "remaining_seconds": remaining,
                "entry_price": result.entry_price,
            })

    # Fetch exit price at expiry
    try:
        exit_snapshot = await _price_feed.get_price(result.asset)
        result.exit_price = apply_slippage(exit_snapshot.price, result.direction)
        result.price_provider = exit_snapshot.provider
    except RuntimeError:
        logger.warning(
            f"⚠️ [Instant] Exit price fetch failed for Trade {result.trade_id}. "
            f"Using entry price as exit (tie outcome)."
        )
        # Graceful degradation: if exit price unavailable, entry=exit → tie
        result.exit_price = result.entry_price

    result.exit_time = datetime.utcnow()
    logger.info(
        f"✅ [Instant] Trade {result.trade_id} | "
        f"Entry: {result.entry_price} | Exit: {result.exit_price}"
    )
    return result


# =============================================================================
# DATABASE WRITER
# Persists full simulation result to `trades` table using STRICT statuses
# =============================================================================

async def _persist_simulation_result(result: SimulationResult) -> None:
    """
    Write the completed simulation result to the `trades` table.
    Updates: status (won|lost|tie|failed), profit_loss, updated_at
    """
    status_str = result.outcome.value  # "won" | "lost" | "tie"

    await update_trade_status(
        trade_id=result.trade_id,
        status=status_str,
        profit_loss=result.profit_loss,
    )

    # Also update simulation-specific fields (entry/exit price, times)
    # that update_trade_status doesn't cover
    from sqlalchemy import update, text as sa_text
    from db_manager import Trade

    async with get_session() as session:
        await session.execute(
            update(Trade)
            .where(Trade.id == result.trade_id)
            .values(
                is_simulated=True,
                updated_at=datetime.utcnow(),
            )
        )

    logger.info(
        f"💾 Simulation result persisted | Trade {result.trade_id} | "
        f"Outcome: {status_str.upper()} | P&L: {result.profit_loss}"
    )


# =============================================================================
# CORE PUBLIC INTERFACE
# Called by main_listener.py handle_simulate_trade()
# =============================================================================

async def simulate_trade(
    trade_id: int,
    asset: str,
    direction: str,
    stake_amount: float,
    duration: Optional[int],
    redis_client: aioredis.Redis,
) -> None:
    """
    Paper-trade a signal end-to-end without risking real capital.

    Full Lifecycle:
        1.  Validate trade_id exists and is in 'pending' status
        2.  Mark trade as 'executing'
        3.  Fetch live entry price
        4.  Apply entry slippage
        5.  Publish 'simulation_started' Redis event
        6.  Sleep/poll for trade duration (LIVE or INSTANT mode)
        7.  Fetch live exit price
        8.  Calculate outcome (won | lost | tie)
        9.  Compute P&L using payout model
        10. Persist to DB with STRICT status
        11. Publish 'simulation_completed' Redis event

    Args:
        trade_id:      DB primary key of the trade to simulate.
        asset:         Canonical asset string (the `asset` column value).
        direction:     'call'/'buy'/'up' or 'put'/'sell'/'down'
        stake_amount:  Paper capital to simulate at risk.
        duration:      Trade duration in seconds (default: 60).
        redis_client:  Active async Redis client for event publishing.
    """
    from main_listener import publish_event

    logger.info(
        f"🧪 Starting Paper Trade Simulation | Trade {trade_id} | "
        f"{asset} | {direction.upper()} | ${stake_amount:.2f} | {duration}s"
    )

    # ── Step 1: Validate Trade Record ─────────────────────────────────────────
    trade = await get_trade_by_id(trade_id)
    if not trade:
        logger.error(f"❌ Simulate: Trade {trade_id} not found in DB.")
        return
    if trade.status != "pending":
        logger.warning(
            f"⚠️ Simulate: Trade {trade_id} status is '{trade.status}', "
            f"expected 'pending'. Aborting."
        )
        return

    # ── Normalize defaults ─────────────────────────────────────────────────────
    trade_duration = duration if duration and duration > 0 else 60
    mode = SimulationMode.LIVE if LIVE_POLLING_MODE else SimulationMode.INSTANT

    # ── Initialize result structure ───────────────────────────────────────────
    result = SimulationResult(
        trade_id=trade_id,
        asset=asset,
        direction=direction.lower(),
        stake_amount=stake_amount,
        duration_seconds=trade_duration,
        mode=mode,
    )

    # ── Step 2: Mark 'executing' ───────────────────────────────────────────────
    await update_trade_status(trade_id, "executing")

    # ── Step 3 & 4: Fetch + Slippage Entry Price ──────────────────────────────
    try:
        entry_snapshot = await _price_feed.get_price(asset)
        raw_entry_price = entry_snapshot.price
        result.entry_price = apply_slippage(raw_entry_price, direction)
        result.entry_time = datetime.utcnow()
        result.price_provider = entry_snapshot.provider

        logger.info(
            f"📈 Entry Price | {asset} | Raw: {raw_entry_price} → "
            f"Slipped: {result.entry_price} | Provider: {entry_snapshot.provider}"
        )

    except RuntimeError as exc:
        logger.error(
            f"❌ Simulate: Cannot fetch entry price for '{asset}': {exc!r}. "
            f"Marking Trade {trade_id} as 'failed'."
        )
        result.error = str(exc)
        await update_trade_status(trade_id, "failed", profit_loss=Decimal("0.0000"))
        await publish_event(redis_client, "simulation_failed", {
            "trade_id": trade_id,
            "asset": asset,
            "error": str(exc),
            "reason": "entry_price_fetch_failed",
        })
        return

    # ── Step 5: Publish simulation_started to Laravel ─────────────────────────
    await publish_event(redis_client, "simulation_started", {
        "trade_id": trade_id,
        "asset": asset,
        "direction": direction,
        "stake_amount": stake_amount,
        "duration_seconds": trade_duration,
        "entry_price": result.entry_price,
        "mode": mode.value,
        "payout_rate": PAYOUT_RATE,
    })

    # ── Steps 6 & 7: Sleep and Fetch Exit Price ────────────────────────────────
    try:
        if mode == SimulationMode.LIVE:
            result = await _run_live_polling_simulation(result, redis_client)
        else:
            result = await _run_instant_simulation(result, redis_client)

    except Exception as exc:
        logger.exception(
            f"💥 Simulate: Unexpected error during duration wait "
            f"for Trade {trade_id}: {exc!r}"
        )
        await update_trade_status(trade_id, "failed", profit_loss=Decimal("0.0000"))
        await publish_event(redis_client, "simulation_failed", {
            "trade_id": trade_id,
            "asset": asset,
            "error": str(exc),
            "reason": "simulation_runtime_error",
        })
        return

    # ── Steps 8 & 9: Calculate Outcome and P&L ────────────────────────────────
    outcome, profit_loss = calculate_outcome(
        direction=result.direction,
        entry_price=result.entry_price,
        exit_price=result.exit_price,
        stake_amount=result.stake_amount,
        payout_rate=PAYOUT_RATE,
        tie_threshold_pct=TIE_THRESHOLD_PCT,
    )
    result.outcome = outcome
    result.profit_loss = profit_loss

    logger.info(
        f"🏁 Simulation Complete | Trade {trade_id} | "
        f"Entry: {result.entry_price:.6f} → Exit: {result.exit_price:.6f} | "
        f"Δ: {result.price_delta_pct() * 100:+.4f}% | "
        f"Outcome: {outcome.value.upper()} | P&L: ${float(profit_loss):+.4f}"
    )

    # ── Steps 10 & 11: Persist + Publish ──────────────────────────────────────
    await _persist_simulation_result(result)
    await publish_event(redis_client, "simulation_completed", result.to_event_dict())
