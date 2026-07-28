# =============================================================================
# broker_executor.py
# Professional Trading Operations Platform — Pocket Option Executor
# =============================================================================

from __future__ import annotations

import asyncio
import os
import re
import time
from datetime import datetime, timedelta
from decimal import Decimal
from typing import Optional, Dict, Any

import redis.asyncio as aioredis
from dotenv import load_dotenv
from loguru import logger
from playwright.async_api import (
    Browser,
    BrowserContext,
    Page,
    Playwright,
    async_playwright,
)

from db_manager import get_trade_by_id, update_trade_status, get_session

from notification_manager import get_notification_manager

# Global notification manager
_notification_manager = None

async def get_nm():
    """Get notification manager singleton"""
    global _notification_manager
    if _notification_manager is None:
        _notification_manager = await get_notification_manager()
    return _notification_manager

from sqlalchemy import text

load_dotenv()

# =============================================================================
# CONFIGURATION & SELECTORS
# =============================================================================

PO_TRADING_URL: str = os.getenv("PO_TRADING_URL", "https://pocketoption.com/en/cabinet/demo-quick-high-low/")
HEADLESS_MODE: bool = os.getenv("PO_HEADLESS", "true").lower() == "true"
BROWSER_TIMEOUT: int = int(os.getenv("PO_TIMEOUT_MS", "30000"))

# Ensure sessions directory exists for multi-tenant isolation
SESSIONS_DIR = "sessions"
os.makedirs(SESSIONS_DIR, exist_ok=True)

class POSelectors:
    ASSET_DROPDOWN_BTN = (
        ".current-symbol, span.current-symbol, a.current-symbol, div.current-symbol, "
        ".pair-holder, .asset-select, span[class*='current-symbol']"
    )
    ASSET_SEARCH_INPUT = "input[type='text'], input[placeholder*='earch'], .search-field, .search-input"
    ASSET_LIST_ITEM = "span.alist__label, li.item, div.asset-item, .list-items .item, li.js-asset-item"

    PAYOUT_PCT = "div.value__val-start, .estimated-profit-block__percent"
    BTN_CALL = "span.switch-state-block__item:has-text('Buy'), span.switch-state-block__item:has-text('Call'), .btn-call"
    BTN_PUT = "span.switch-state-block__item:has-text('Sell'), span.switch-state-block__item:has-text('Put'), .btn-put"
    TRADES_SIDEBAR_BTN = "a.trades-button, div[data-tab='history'], a:has-text('Trades')"
    CLOSED_TRADES_TAB = "a:has-text('Closed'), a.flex-centered:has-text('Closed'), li[data-tab='closed']"
    BROKER_TIMEZONE = ".current-time__zone"


# =============================================================================
# DOM AUTOMATION HELPERS
# =============================================================================

async def _calculate_target_timestamp(page: Page, target_time_str: str) -> float:
    try:
        tz_element = page.locator(POSelectors.BROKER_TIMEZONE).first
        await tz_element.wait_for(state="attached", timeout=3000)
        tz_text = await tz_element.text_content() or "UTC+0"

        match = re.search(r'UTC([+-]\d+)(?::(\d+))?', tz_text.strip())
        offset_hours = 0
        offset_minutes = 0

        if match:
            offset_hours = int(match.group(1))
            offset_minutes = int(match.group(2)) if match.group(2) else 0
            if offset_hours < 0:
                offset_minutes = -offset_minutes

        now_utc = datetime.utcnow()
        broker_now = now_utc + timedelta(hours=offset_hours, minutes=offset_minutes)

        parts = target_time_str.split(":")
        th = int(parts[0])
        tm = int(parts[1])
        ts = int(parts[2]) if len(parts) > 2 else 0

        target_broker_time = broker_now.replace(hour=th, minute=tm, second=ts, microsecond=0)
        target_utc = target_broker_time - timedelta(hours=offset_hours, minutes=offset_minutes)
        target_timestamp = target_utc.timestamp()

        logger.debug(f"   -> Broker Timezone detected: {tz_text} (Target entry computed at Unix: {target_timestamp})")
        return target_timestamp

    except Exception as e:
        logger.error(f"⚠️ Failed to parse broker timezone for {target_time_str}: {e}. Executing immediately.")
        return time.time()


async def _select_asset(page: Page, target_asset: str) -> None:
    clean_name = target_asset.upper().replace("/", "").replace(" ", "").replace("_OTC", "").replace("(OTC)", "").replace("-OTC", "").strip()
    logger.debug(f"🔍 Selecting asset: '{target_asset}' (Searching for: '{clean_name}', Forcing OTC)")

    try:
        logger.debug("   -> Step 1: Locating Asset Dropdown...")
        dropdown = page.locator(POSelectors.ASSET_DROPDOWN_BTN).first
        await dropdown.wait_for(state="attached", timeout=10000)
        try:
            await dropdown.click(force=True, timeout=3000)
        except:
            await dropdown.evaluate("el => el.click()")
        await asyncio.sleep(1.0)
    except Exception as e:
        raise RuntimeError(f"Step 1 Failed (Could not find/click asset dropdown): {e}")

    try:
        logger.debug("   -> Step 2: Typing in search box...")
        await asyncio.sleep(1.0)
        try:
            box = page.locator(POSelectors.ASSET_SEARCH_INPUT).first
            await box.wait_for(state="attached", timeout=3000)
            await box.fill(clean_name)
        except Exception:
            logger.debug("      Search box not strictly found, relying on keyboard auto-focus...")
            await page.keyboard.type(clean_name, delay=100)
        await asyncio.sleep(1.0)
    except Exception as e:
        raise RuntimeError(f"Step 2 Failed (Could not type asset name): {e}")

    try:
        logger.debug("   -> Step 3: Clicking the asset result (Forcing OTC)...")
        if len(clean_name) == 6:
            regex_str = rf"{clean_name[:3]}[/]?{clean_name[3:]}.*OTC"
        else:
            regex_str = rf"{clean_name}.*OTC"

        target_regex = re.compile(regex_str, re.IGNORECASE)
        await asyncio.sleep(1.0)

        results = await page.locator(POSelectors.ASSET_LIST_ITEM).all()
        clicked = False

        for res in results:
            if await res.is_visible():
                text_content = await res.text_content()
                if text_content and target_regex.search(text_content):
                    logger.debug(f"      Matched text: '{text_content}'")
                    try:
                        await res.click(force=True, timeout=3000)
                    except:
                        await res.evaluate("el => el.click()")
                    clicked = True
                    break

        if not clicked:
            raise RuntimeError(f"OTC Pair matching '{regex_str}' not found or not visible in the list.")

        await asyncio.sleep(1.0)
    except Exception as e:
        raise RuntimeError(f"Step 3 Failed (Could not click the searched asset): {e}")


async def _set_time(page: Page, duration_seconds: int) -> None:
    logger.debug(f"⚙️ Setting Duration to {duration_seconds}s...")
    try:
        target_tf = None
        if duration_seconds < 60:
            target_tf = f"S{duration_seconds}"
        elif duration_seconds % 60 == 0:
            target_tf = f"M{duration_seconds // 60}"

        time_set_successfully = False

        if target_tf:
            logger.debug(f"   -> Executing JS to hunt and click '{target_tf}' button...")
            js_script = """
            async (targetText) => {
                let timeDivs = document.querySelectorAll('div.value__val');
                let timeContainer = null;
                for (let div of timeDivs) {
                    if (div.textContent.includes(':')) {
                        timeContainer = div;
                        break;
                    }
                }
                if (timeContainer) timeContainer.click();
                for (let i = 0; i < 30; i++) {
                    await new Promise(r => setTimeout(r, 100));
                    let items = document.querySelectorAll('.dops__timeframes-item');
                    for (let item of items) {
                        if (item.textContent.trim() === targetText) {
                            item.click();
                            return true;
                        }
                    }
                }
                return false;
            }
            """
            time_set_successfully = await page.evaluate(js_script, target_tf)
            if time_set_successfully:
                logger.debug(f"   -> ✅ Successfully clicked native time selector: {target_tf}")
            else:
                logger.warning(f"   -> ⚠️ Quick button '{target_tf}' was never found in the DOM by JS.")

        if not time_set_successfully:
            logger.warning(f"   -> ⚠️ Falling back to typing the exact time...")
            hours = duration_seconds // 3600
            minutes = (duration_seconds % 3600) // 60
            seconds = duration_seconds % 60
            time_formatted = f"{hours:02d}:{minutes:02d}:{seconds:02d}"

            value_divs = await page.locator("div.value__val").all()
            for div in value_divs:
                if await div.is_visible():
                    txt = await div.text_content() or ""
                    if ":" in txt:
                        await div.click(force=True)
                        break

            await page.keyboard.press("End")
            for _ in range(10):
                await page.keyboard.press("Backspace")
                await page.keyboard.press("Delete")

            await page.keyboard.type(time_formatted, delay=50)
            await page.keyboard.press("Enter")

        await asyncio.sleep(0.3)
    except Exception as exc:
        raise RuntimeError(f"UI Time Setup Failed: {exc}")


async def _set_stake(page: Page, stake: float) -> None:
    logger.debug(f"⚙️ Setting Stake to ${stake:.2f}...")
    try:
        value_divs = await page.locator("div.value__val").all()
        stake_div = None
        for div in value_divs:
            if await div.is_visible():
                txt = await div.text_content() or ""
                if ":" not in txt and "%" not in txt:
                    stake_div = div
                    break

        if not stake_div:
            raise RuntimeError("Could not find the Stake field.")

        await stake_div.click(force=True)
        await asyncio.sleep(0.1)

        await page.keyboard.press("End")
        for _ in range(8):
            await page.keyboard.press("Backspace")
            await page.keyboard.press("Delete")

        await page.keyboard.type(str(stake), delay=10)
        await page.keyboard.press("Enter")
        await asyncio.sleep(0.1)

    except Exception as exc:
        raise RuntimeError(f"UI Stake Setup Failed: {exc}")


async def _click_trade_button(page: Page, direction: str) -> None:
    direction_lower = direction.lower()
    logger.info(f"🎯 Executing physical click: {direction_lower.upper()}")
    try:
        if direction_lower in ("call", "buy", "up"):
            await page.locator(POSelectors.BTN_CALL).first.wait_for(state="attached", timeout=5000)
            btns = await page.locator(POSelectors.BTN_CALL).all()
        elif direction_lower in ("put", "sell", "down"):
            await page.locator(POSelectors.BTN_PUT).first.wait_for(state="attached", timeout=5000)
            btns = await page.locator(POSelectors.BTN_PUT).all()
        else:
            raise ValueError(f"Invalid direction: {direction}")

        for btn in btns:
            if await btn.is_visible():
                try:
                    await btn.click(force=True, timeout=3000)
                except:
                    await btn.evaluate("el => el.click()")
                break

        await asyncio.sleep(0.2)
    except Exception as exc:
        raise RuntimeError(f"UI Button Click Failed for {direction}: {exc}")


# =============================================================================
# BROWSER MANAGER SINGLETON
# =============================================================================

class POBrowserManager:
    _instance: Optional["POBrowserManager"] = None
    _ui_lock: asyncio.Lock = asyncio.Lock()

    def __init__(self) -> None:
        self.playwright: Optional[Playwright] = None
        self.browser: Optional[Browser] = None
        self.context: Optional[BrowserContext] = None
        self.page: Optional[Page] = None
        self.is_initialized: bool = False

        self.current_asset: Optional[str] = None
        self.current_duration: Optional[int] = None
        self.current_account_id: Optional[int] = None

    @classmethod
    def get_instance(cls) -> "POBrowserManager":
        if cls._instance is None:
            cls._instance = POBrowserManager()
        return cls._instance

    def _get_session_path(self, account_id: int) -> str:
        """Returns the isolated session file path for a specific account."""
        return os.path.join(SESSIONS_DIR, f"session_acc_{account_id}.json")

    async def initialize(self, account_id: int, force_visible: bool = False) -> None:
        """Initializes the browser. If account_id changes, it forces a fresh context."""

        # If already initialized for THIS exact account, do nothing
        if self.is_initialized and self.page and not self.page.is_closed() and self.current_account_id == account_id and not force_visible:
            return

        # If switching accounts, close the old context safely first
        if self.is_initialized:
            logger.info(f"🔄 Switching browser context from Account {self.current_account_id} to {account_id}...")
            await self.close()

        logger.info(f"🌐 Launching Playwright Chromium for Account #{account_id}...")

        if not self.playwright:
            self.playwright = await async_playwright().start()

        # If forcing visible (for interactive login), override HEADLESS_MODE
        is_headless = False if force_visible else HEADLESS_MODE

        self.browser = await self.playwright.chromium.launch(
            headless=is_headless,
            args=[
                "--disable-blink-features=AutomationControlled",
                "--no-sandbox",
                "--disable-infobars",
                "--disable-dev-shm-usage",
            ],
        )

        context_options = {
            "viewport": {"width": 1366, "height": 768},
            "user_agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36",
        }

        # Multi-Tenant Session Isolation
        session_file = self._get_session_path(account_id)
        if os.path.exists(session_file):
            logger.info(f"🔑 Loading isolated session for Account #{account_id} from: {session_file}")
            context_options["storage_state"] = session_file
        else:
            logger.warning(f"⚠️ No session file found for Account #{account_id}. Manual login may be required.")

        self.context = await self.browser.new_context(**context_options)
        self.page = await self.context.new_page()
        self.page.set_default_timeout(BROWSER_TIMEOUT)
        self.current_account_id = account_id

        logger.info(f"🧭 Navigating to PO Trading Platform: {PO_TRADING_URL}")
        try:
            await self.page.goto(PO_TRADING_URL, wait_until="domcontentloaded", timeout=60000)
            await asyncio.sleep(3)
            self.is_initialized = True
        except Exception as exc:
            logger.critical(f"❌ Failed to load PO trading URL: {exc!r}")
            await self.close()
            raise

    async def save_session(self) -> None:
        if self.context and self.current_account_id:
            path = self._get_session_path(self.current_account_id)
            await self.context.storage_state(path=path)
            logger.debug(f"💾 Saved session state for Account #{self.current_account_id}")

    async def take_screenshot(self, name_prefix: str = "error") -> str:
        os.makedirs("logs/screenshots", exist_ok=True)
        timestamp = datetime.utcnow().strftime("%Y%m%d_%H%M%S")
        filepath = f"logs/screenshots/{name_prefix}_{timestamp}.png"
        if self.page and not self.page.is_closed():
            try:
                await self.page.screenshot(path=filepath, full_page=True)
                logger.info(f"📸 Screenshot saved to: {filepath}")
                return filepath
            except Exception as e:
                logger.error(f"Failed to capture screenshot: {e!r}")
        return ""

    async def close(self) -> None:
        try:
            if self.context:
                await self.save_session()
                await self.context.close()
            if self.browser:
                await self.browser.close()
        except Exception as e:
            logger.error(f"Error during Playwright shutdown: {e!r}")
        finally:
            self.is_initialized = False
            self.page = None
            self.current_asset = None
            self.current_duration = None
            self.current_account_id = None


# =============================================================================
# 🔥 NEW: INTERACTIVE LOGIN INTERCEPTOR 🔥
# =============================================================================

async def verify_account_interactive(account_id: int, credentials: Dict[str, Any], redis_client: aioredis.Redis) -> None:
    """
    Pops up a visible browser window, allowing the user to manually log in.
    Once the bot detects the trading chart, it steals the cookies, saves them,
    updates the database to "Verified", and closes the window.
    """
    logger.info(f"🛠️ INTERACTIVE VERIFICATION STARTED FOR ACCOUNT #{account_id}")
    logger.info("A visible browser window will now open. Please log in manually.")

    browser_mgr = POBrowserManager.get_instance()

    async with browser_mgr._ui_lock:
        try:
            # Force headless=False so the user can see it
            await browser_mgr.initialize(account_id=account_id, force_visible=True)
            page = browser_mgr.page

            # Wait in a loop until the user logs in and the balance block appears
            logger.info("⏳ Waiting for user to complete manual login and CAPTCHA...")

            success = False
            for attempt in range(60): # Give them up to 5 minutes (60 * 5s)
                try:
                    # Check if the balance div exists (proof of successful login)
                    balance_div = page.locator(".balance-info-block__data, .balance__value, span.js-hd").first
                    if await balance_div.is_visible(timeout=2000):
                        logger.success("🎯 Login detected! Capturing secure session cookies...")
                        await browser_mgr.save_session()
                        success = True
                        break
                except Exception:
                    pass

                logger.debug(f"   Still waiting for login... (Attempt {attempt+1}/60)")
                await asyncio.sleep(5)

            if success:
                # Update Laravel DB status to 'verified'
                async with get_session() as session:
                    await session.execute(
                        text("UPDATE trading_accounts SET status = 'verified', last_synced_at = UTC_TIMESTAMP() WHERE id = :id"),
                        {"id": account_id}
                    )
                logger.success(f"✅ Account #{account_id} is now VERIFIED and locked in.")
            else:
                logger.error("❌ Manual login timed out after 5 minutes.")
                async with get_session() as session:
                    await session.execute(
                        text("UPDATE trading_accounts SET status = 'connection_error', last_error = 'Manual login timed out' WHERE id = :id"),
                        {"id": account_id}
                    )

        except Exception as e:
            logger.error(f"❌ Interactive login failed: {e}")
            async with get_session() as session:
                await session.execute(
                    text("UPDATE trading_accounts SET status = 'connection_error', last_error = :err WHERE id = :id"),
                    {"err": str(e)[:250], "id": account_id}
                )
        finally:
            logger.info("🧹 Closing visible interactive browser...")
            await browser_mgr.close()


# =============================================================================
# 🔥 ZERO-LATENCY OUTCOME MONITORING & MARTINGALE COROUTINE 🔥
# =============================================================================

async def monitor_trade_outcome(
    trade_id: int, asset: str, direction: str, duration_seconds: int, stake_amount: float,
    trading_account_id: int, redis_client: aioredis.Redis, current_step: int = 0,
    max_steps: int = 0, mtg_multiplier: float = 2.0, payout_pct: float = 82.0
) -> None:
    logger.info(f"⏳ Monitoring Trade {trade_id} (MTG Step {current_step}/{max_steps})...")

    status: str = "lost"
    pl: Decimal = Decimal("-" + str(stake_amount))

    browser_mgr = POBrowserManager.get_instance()
    trade_start_time = time.time()
    old_trade_text = ""

    async with browser_mgr._ui_lock:
        try:
            page = browser_mgr.page

            closed_tab = page.locator(POSelectors.CLOSED_TRADES_TAB).first
            if not await closed_tab.is_visible():
                history_btn = page.locator(POSelectors.TRADES_SIDEBAR_BTN).first
                if await history_btn.count() > 0:
                    await history_btn.click(force=True)
                    await asyncio.sleep(0.3)

            if await closed_tab.is_visible():
                await closed_tab.click(force=True)
                await asyncio.sleep(0.3)

            js_get_top = """() => {
                let rows = document.querySelectorAll('.item-row');
                if (!rows || rows.length === 0) return null;
                for (let i = 0; i < rows.length; i++) {
                    let block = rows[i].parentElement;
                    let blockRows = block.querySelectorAll('.item-row');
                    if (blockRows.length >= 2) {
                        let secondRow = blockRows[1];
                        let divs = Array.from(secondRow.children);
                        if (divs.length > 0) {
                            let lastDiv = divs[divs.length - 1];
                            return {
                                text: lastDiv.innerText.trim(),
                                isWin: lastDiv.classList.contains('price-up') || lastDiv.innerText.includes('+'),
                                fullText: block.innerText.trim()
                            };
                        }
                    }
                }
                return null;
            }"""

            old_trade_data = await page.evaluate(js_get_top)
            if old_trade_data:
                old_trade_text = old_trade_data['fullText']

        except Exception as exc:
            logger.error(f"⚠️ Error preparing outcome UI: {exc!r}")

    elapsed_setup_time = time.time() - trade_start_time
    sleep_time = max(0.1, duration_seconds - elapsed_setup_time)
    logger.debug(f"      Sleeping exactly {sleep_time:.2f}s until expiration...")
    await asyncio.sleep(sleep_time)

    async with browser_mgr._ui_lock:
        try:
            page = browser_mgr.page
            poll_attempts = 0
            new_trade_found = False

            while poll_attempts < 100:
                current_trade_data = await page.evaluate(js_get_top)

                if current_trade_data and current_trade_data['fullText'] != old_trade_text:
                    logger.debug(f"      🔥 INSTANT OUTCOME DETECTED: {current_trade_data['fullText'].replace(chr(10), ' ')}")
                    t_text = current_trade_data['text']

                    if current_trade_data['isWin'] or "+" in t_text:
                        status = "won"
                        profit_match = re.search(r"\+\$?(\d+\.?\d*)", t_text)
                        if profit_match: pl = Decimal(profit_match.group(1))
                        else: pl = Decimal(str(round(stake_amount * (payout_pct / 100.0), 4)))
                    elif "$0" in t_text or "0.00" in t_text:
                        status = "lost"
                        pl = Decimal("-" + str(stake_amount))
                    else:
                        status = "tie"
                        pl = Decimal("0.00")

                    new_trade_found = True
                    break

                await asyncio.sleep(0.1)
                poll_attempts += 1

            if not new_trade_found:
                logger.warning("⚠️ Trade outcome not detected instantly! Assuming LOSS to trigger safety Martingale.")
                status = "lost"
                pl = Decimal("-" + str(stake_amount))

        except Exception as exc:
            logger.error(f"⚠️ Error scraping outcome UI for Trade {trade_id}: {exc!r}")
            await browser_mgr.take_screenshot(f"outcome_error_trade_{trade_id}")

    logger.info(f"📊 Trade {trade_id} Closed | Status: {status.upper()} | P&L: ${pl}")
    await update_trade_status(trade_id=trade_id, status=status, profit_loss=pl)

    # Notify trade completed
    try:
        nm = await get_nm()
        await nm.notify_trade_completed(
            user_id=trade.user_id,
            trade_data={
                "trade_id": trade_id,
                "pair": trade.pair,
                "outcome": status,
                "pnl": float(pl) if pl else 0.0
            }
        )
    except Exception as e:
        logger.warning(f"📱 Notification failed: {e}")

    try:
        from main_listener import publish_event
        await publish_event(redis_client, "trade_closed", {
            "trade_id": trade_id, "asset": asset, "status": status, "profit_loss": float(pl), "closed_at": datetime.utcnow().isoformat(),
        })
    except ImportError:
        pass

    if status == "lost" and current_step < max_steps:
        next_step = current_step + 1
        new_stake = round(stake_amount * mtg_multiplier, 2)
        logger.warning(f"🔄 LOSS DETECTED! Triggering Martingale Step {next_step} for ${new_stake} (Multiplier: {mtg_multiplier}x)...")

        from db_manager import insert_trade
        original_trade = await get_trade_by_id(trade_id)

        trade_data = {
            "user_id": original_trade.user_id if original_trade else 1,
            "trading_account_id": trading_account_id,
            "parsed_signal_id": original_trade.parsed_signal_id if original_trade else None,
            "asset": asset, "direction": direction, "duration_seconds": duration_seconds,
            "stake_amount": new_stake, "status": "pending"
        }

        new_trade = await insert_trade(trade_data)
        asyncio.create_task(
            execute_trade(
                trade_id=new_trade.id, asset=asset, direction=direction, stake_amount=new_stake,
                duration_seconds=duration_seconds, trading_account_id=trading_account_id,
                redis_client=redis_client, current_step=next_step, max_steps=max_steps, mtg_multiplier=mtg_multiplier
            ), name=f"mtg_execute_{new_trade.id}"
        )


# =============================================================================
# ACCOUNT BALANCE SYNC FUNCTION
# =============================================================================

async def sync_account_balance(account_id: int, redis_client: aioredis.Redis) -> None:
    logger.info(f"🔄 Syncing account balance for Account #{account_id}...")
    browser_mgr = POBrowserManager.get_instance()

    async with browser_mgr._ui_lock:
        try:
            await browser_mgr.initialize(account_id=account_id)
            page = browser_mgr.page
            await asyncio.sleep(1.0)

            js_get_balance = """() => {
                let hdSpan = document.querySelector('span.js-hd[data-hd-show]');
                if (hdSpan && hdSpan.hasAttribute('data-hd-show')) {
                    return hdSpan.getAttribute('data-hd-show');
                }

                let selectors = ['.balance-info-block__data', '.balance__value', '.amount', 'div[data-balance]'];
                for (let sel of selectors) {
                    let elements = document.querySelectorAll(sel);
                    for (let el of elements) {
                        let txt = el.innerText.trim();
                        if (txt.match(/[\\d\\.]+/)) return txt;
                    }
                }
                return null;
            }"""

            balance_text = await page.evaluate(js_get_balance)

            if not balance_text:
                raise RuntimeError("Could not locate the balance element on the screen. (Are you logged in?)")

            clean_str = re.sub(r'[^\d.]', '', str(balance_text))
            if not clean_str:
                raise RuntimeError(f"Balance text found but contained no numbers. Raw text: '{balance_text}'")

            current_balance = float(clean_str)

            from db_manager import get_session
            from sqlalchemy import text
            async with get_session() as session:
                await session.execute(
                    text("UPDATE trading_accounts SET balance = :bal, updated_at = UTC_TIMESTAMP() WHERE id = :id"),
                    {"bal": current_balance, "id": account_id}
                )

            logger.success(f"💰 Account #{account_id} balance synced successfully: ${current_balance:.2f}")

            try:
                from main_listener import publish_event
                await publish_event(redis_client, "sync_completed", {
                    "account_id": account_id, "balance": current_balance, "timestamp": datetime.utcnow().isoformat()
                })
            except ImportError:
                pass

        except Exception as e:
            logger.error(f"❌ Failed to sync balance for Account #{account_id}: {e}")
            try:
                from main_listener import publish_event
                await publish_event(redis_client, "sync_failed", {
                    "account_id": account_id, "error": str(e)
                })
            except ImportError:
                pass


# =============================================================================
# CORE EXECUTION ROUTINE
# =============================================================================

async def execute_trade(
    trade_id: int, asset: str, direction: str, stake_amount: float, duration_seconds: int,
    trading_account_id: int, redis_client: aioredis.Redis, current_step: int = 0,
    max_steps: int = 0, mtg_multiplier: float = 2.0, target_time_str: Optional[str] = None
) -> None:

    logger.info(f"🚀 Execution Started: Trade {trade_id} | {asset} | {direction.upper()} | ${stake_amount} (MTG: {current_step}/{max_steps})")

    trade = await get_trade_by_id(trade_id)
    if not trade or trade.status != "pending":
        logger.warning(f"⚠️ Aborting execution: Trade {trade_id} is not pending.")
        return

    await update_trade_status(trade_id, "executing")

    # Notify trade opened
    try:
        nm = await get_nm()
        await nm.notify_trade_executed(
            user_id=trade.user_id,
            trade_data={
                "trade_id": trade_id,
                "pair": asset,
                "direction": direction,
                "stake": stake_amount,
                "duration": duration_seconds
            }
        )
    except Exception as e:
        logger.warning(f"📱 Notification failed: {e}")

    try:
        from main_listener import publish_event
        await publish_event(redis_client, "trade_executing", {
            "trade_id": trade_id, "asset": asset, "direction": direction, "stake_amount": stake_amount, "duration_seconds": duration_seconds
        })
    except ImportError:
        pass

    browser_mgr = POBrowserManager.get_instance()
    payout_pct = 82.0
    clean_asset = asset.upper().replace(" ", "")

    async with browser_mgr._ui_lock:
        try:
            await browser_mgr.initialize(account_id=trading_account_id)
            page = browser_mgr.page

            if browser_mgr.current_asset != clean_asset:
                await _select_asset(page, asset)
                browser_mgr.current_asset = clean_asset
            else:
                logger.info(f"⚡ Fast Execution: Asset '{clean_asset}' is already selected.")

            if browser_mgr.current_duration != duration_seconds:
                await _set_time(page, duration_seconds)
                browser_mgr.current_duration = duration_seconds
            else:
                logger.info(f"⚡ Fast Execution: Duration '{duration_seconds}s' is already set.")

            await _set_stake(page, stake_amount)

            try:
                pct_elements = await page.locator(POSelectors.PAYOUT_PCT).filter(has_text="%").all()
                for el in pct_elements:
                    if await el.is_visible():
                        txt = await el.text_content()
                        match = re.search(r'(\d+)', txt)
                        if match:
                            payout_pct = float(match.group(1))
                            logger.info(f"📈 Scraped Actual Payout: {payout_pct}%")
                            async with get_session() as session:
                                await session.execute(text("UPDATE trades SET payout_percentage = :pct WHERE id = :id"), {"pct": payout_pct, "id": trade_id})
                            break
            except Exception as e:
                logger.debug(f"Could not scrape payout percentage: {e}")

            if target_time_str and current_step == 0:
                target_timestamp = await _calculate_target_timestamp(page, target_time_str)
                time_diff = target_timestamp - time.time()

                if time_diff > 0:
                    logger.info(f"⏱️ Trade Prepared. Finger on the trigger. Waiting {time_diff:.3f}s for clock to strike {target_time_str}...")
                    if time_diff > 0.5: await asyncio.sleep(time_diff - 0.5)
                    while time.time() < target_timestamp: await asyncio.sleep(0.001)
                else:
                    logger.warning(f"⚠️ Target entry time ({target_time_str}) has already passed by {abs(time_diff):.3f}s! Executing immediately.")

            await _click_trade_button(page, direction)
            await browser_mgr.save_session()

        except Exception as exc:
            logger.critical(f"💥 UI Execution FAILED for Trade {trade_id}: {exc!r}")
            await browser_mgr.take_screenshot(f"fail_trade_{trade_id}")
            safe_error = str(exc)[:450]
            await update_trade_status(trade_id, "failed", failure_reason=safe_error)
            return

    logger.info(f"✅ Trade {trade_id} successfully sent to PO broker. Spawning outcome monitor...")

    asyncio.create_task(
        monitor_trade_outcome(
            trade_id=trade_id, asset=asset, direction=direction, duration_seconds=duration_seconds,
            stake_amount=stake_amount, trading_account_id=trading_account_id, redis_client=redis_client,
            current_step=current_step, max_steps=max_steps, mtg_multiplier=mtg_multiplier, payout_pct=payout_pct
        ), name=f"monitor_po_trade_{trade_id}",
    )
