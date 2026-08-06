from __future__ import annotations

import asyncio
import re
import time
from dataclasses import dataclass
from typing import Optional

from loguru import logger

from tos.models.trade_command import TradeCommand
from playwright.async_api import Page

from .browser import POBrowserManager
from .ui import (
    POSelectors,
    calculate_target_timestamp,
    select_asset,
    set_time,
    set_stake,
    click_trade_button,
    scrape_payout_percentage,
)

@dataclass(slots=True)
class BrokerAccount:
    balance: float
    payout: float
    connected: bool
    account_id: int

@dataclass(slots=True)
class ExecutionResult:
    status: str
    profit_loss: float
    payout_percent: float
    balance_after_trade: float
    raw_outcome: str

class PocketOptionExecutor:

    DEMO_URL = "https://pocketoption.com/en/cabinet/demo-quick-high-low/"
    REAL_URL = "https://pocketoption.com/en/cabinet/quick-high-low/USD/"

    def __init__(
        self,
        trading_url: str = None,
        session_dir: str = "/home/asus/Projects/trading-platform/trading-platform/trading_backend/sessions",
        headless: bool = True,
        timeout_ms: int = 30000,
    ):
        self._browser = POBrowserManager()
        self._trading_url = trading_url or self.DEMO_URL
        self._session_dir = session_dir
        self._headless = headless
        self._timeout_ms = timeout_ms

        #
        # Staged execution state.
        # These fields are not used by the current execution path.
        # They prepare the broker for staged execution in Phase 3.
        #
        self._prepared_command: Optional[TradeCommand] = None
        self._prepared_payout: Optional[float] = None
        self._prepared_ready: bool = False

        #
        # Active submitted trade.
        #
        self._active_command: Optional[TradeCommand] = None
        self._active_payout: Optional[float] = None


    def clear_prepared_trade(self) -> None:

        self._prepared_command = None
        self._prepared_payout = None
        self._prepared_ready = False

    @property
    def has_prepared_trade(self) -> bool:

        return self._prepared_ready

    async def prepare_trade(
        self,
        command: TradeCommand,
    ) -> None:

        self.clear_prepared_trade()

        page = await self.connect(
            command.account_id,
        )

        await self._prepare_asset(
            page,
            command.pair,
        )

        await self._prepare_duration(
            page,
            command.duration_seconds,
        )

        await self._prepare_stake(
            page,
            command.stake,
        )

        self._prepared_payout = await scrape_payout_percentage(
            page,
        )

        self._prepared_command = command
        self._prepared_ready = True


    async def submit_prepared_trade(
        self,
    ) -> float:

        if (
            not self._prepared_ready
            or self._prepared_command is None
        ):
            raise RuntimeError(
                "No prepared trade is available."
            )

        page = self._browser.page

        if page is None:
            raise RuntimeError(
                "Browser not connected."
            )

        await self._wait_for_entry(
            page,
            self._prepared_command.entry_time,
        )

        await self._submit_trade(
            page,
            self._prepared_command.direction,
        )

        #
        # Promote the prepared trade to the active trade.
        #
        self._active_command = self._prepared_command
        self._active_payout = self._prepared_payout

        self._prepared_command = None
        self._prepared_payout = None
        self._prepared_ready = False

        return self._active_payout or 0.0

    async def connect(
        self,
        account_id: int,
        mode: str = "DEMO",
    ) -> Page:

        mode = (mode or "DEMO").upper()

        self._trading_url = (
            self.REAL_URL
            if mode == "REAL"
            else self.DEMO_URL
        )

        print(f"🌍 Using Pocket Option URL: {self._trading_url}", flush=True)

        await self._browser.initialize(
            account_id=account_id,
            trading_url=self._trading_url,
            session_dir=self._session_dir,
            headless=self._headless,
            timeout_ms=self._timeout_ms,
        )
        return self._browser.page

    async def disconnect(self) -> None:
        await self._browser.close()

    async def sync_balance(self, account_id: int) -> float:
        page = await self.connect(account_id)
        await asyncio.sleep(2.0)

        # Ignore hidden elements so we don't accidentally grab a hidden 0.00
        js_get_balance = """
        () => {
            let hdSpan = document.querySelector('span.js-hd[data-hd-show]');
            if (hdSpan && hdSpan.offsetParent !== null && hdSpan.hasAttribute('data-hd-show')) {
                return hdSpan.getAttribute('data-hd-show');
            }
            let selectors = [
                '.balance-item--current .balance-item__amount', 
                '.balance-item__amount', 
                '.balance-info-block__data', 
                '.balance__value', 
                '.amount', 
                'div[data-balance]'
            ];
            for (let sel of selectors) {
                let elements = document.querySelectorAll(sel);
                for (let el of elements) {
                    if (el.offsetParent === null) continue; // Skip hidden elements
                    let txt = el.innerText.trim();
                    if (txt.match(/[\\d\\.]+/)) return txt;
                }
            }
            return null;
        }
        """

        balance_text = await page.evaluate(js_get_balance)
        if not balance_text:
            raise RuntimeError("Could not locate balance on Pocket Option screen.")

        clean_str = re.sub(r'[^\d.]', '', str(balance_text))
        if not clean_str:
            raise RuntimeError(f"Balance text found but contained no numbers. Raw text: '{balance_text}'")

        return float(clean_str)

    async def precheck_asset(self, account_id: int, asset: str) -> tuple[bool, float]:
        page = await self.connect(account_id)
        clean_asset = asset.upper().replace(" ", "")

        if self._browser.current_asset != clean_asset:
            available = await select_asset(page, asset)
            if available:
                self._browser.current_asset = clean_asset
            else:
                return False, 0.0
        else:
            available = True

        payout = await scrape_payout_percentage(page)
        return available, payout

    async def _prepare_asset(
        self,
        page: Page,
        pair: str,
    ) -> None:

        clean_asset = pair.upper().replace(" ", "")

        if self._browser.current_asset == clean_asset:
            return

        selected = await select_asset(
            page,
            pair,
        )

        if not selected:
            raise RuntimeError(
                f"Asset '{pair}' not available in Pocket Option."
            )

        self._browser.current_asset = clean_asset


    async def _prepare_duration(
        self,
        page: Page,
        duration_seconds: int,
    ) -> None:

        #
        # Never trust the local cache.
        #
        # Pocket Option can change the selected timeframe after
        # reconnects, refreshes, account switches, or manual UI
        # interaction. Always verify the broker UI.
        #
        await set_time(
            page,
            duration_seconds,
        )

        self._browser.current_duration = duration_seconds


    async def _prepare_stake(
        self,
        page: Page,
        stake: float,
    ) -> None:

        await set_stake(
            page,
            stake,
        )



    async def _submit_trade(
        self,
        page: Page,
        direction: str,
    ) -> None:

        await click_trade_button(
            page,
            direction,
        )

        await self._browser.save_session(
            self._session_dir,
        )

    async def _wait_for_entry(
        self,
        page: Page,
        entry_time: Optional[str],
    ) -> None:

        if not entry_time:
            return

        target_timestamp = await calculate_target_timestamp(
            page,
            entry_time,
        )

        time_diff = target_timestamp - time.time()

        logger.info(
            f"Target Timestamp : {target_timestamp:.6f}"
        )

        logger.info(
            f"Current Time     : {time.time():.6f}"
        )

        if time_diff <= 0:
            return

        logger.info(
            f"⏱️ Waiting {time_diff:.3f}s for UTC-4 entry {entry_time}:00"
        )

        if time_diff > 0.250:
            await asyncio.sleep(time_diff - 0.200)

        while True:

            now = time.time()

            if now >= target_timestamp:

                logger.info(
                    f"🎯 Trigger Offset: {(now - target_timestamp) * 1000:.3f} ms"
                )

                return

            await asyncio.sleep(0)


    async def execute_order(
        self,
        account_id: int,
        pair: str,
        direction: str,
        stake: float,
        duration_seconds: int,
        entry_time: Optional[str] = None,
    ) -> float:
        page = await self.connect(account_id)

        await self._prepare_asset(
            page,
            pair,
        )

        await self._prepare_duration(
            page,
            duration_seconds,
        )

        await self._prepare_stake(
            page,
            stake,
        )
        payout_pct = await scrape_payout_percentage(page)

        await self._wait_for_entry(
            page,
            entry_time,
        )

        await self._submit_trade(
            page,
            direction,
        )
        return payout_pct


    async def _read_balance_after_trade(self) -> float:

        page = self._browser.page

        if page is None:
            raise RuntimeError("Browser not connected.")

        js_get_balance = """
        () => {
            let hdSpan = document.querySelector('span.js-hd[data-hd-show]');
            if (hdSpan && hdSpan.offsetParent !== null && hdSpan.hasAttribute('data-hd-show')) {
                return hdSpan.getAttribute('data-hd-show');
            }

            let selectors = [
                '.balance-item--current .balance-item__amount',
                '.balance-item__amount',
                '.balance-info-block__data',
                '.balance__value',
                '.amount',
                'div[data-balance]'
            ];

            for (let sel of selectors) {

                let elements = document.querySelectorAll(sel);

                for (let el of elements) {

                    if (el.offsetParent === null)
                        continue;

                    let txt = el.innerText.trim();

                    if (txt.match(/[\\d\\.]+/))
                        return txt;
                }
            }

            return null;
        }
        """

        balance_text = await page.evaluate(js_get_balance)

        if not balance_text:
            raise RuntimeError("Unable to read broker balance after trade.")

        clean = re.sub(r'[^\d.]', '', str(balance_text))

        return float(clean)

    async def wait_for_outcome(
        self,
        duration_seconds: int | None = None,
        stake_amount: float | None = None,
        payout_pct: float | None = None,
    ) -> ExecutionResult:
        page = self._browser.page
        if not page:
            raise RuntimeError("Browser not connected.")

        if self._active_command is not None:

            if duration_seconds is None:
                duration_seconds = self._active_command.duration_seconds

            if stake_amount is None:
                stake_amount = self._active_command.stake

        if payout_pct is None:
            payout_pct = self._active_payout or 0.0

        trade_start_time = time.time()
        old_trade_text = ""

        try:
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

        elapsed = time.time() - trade_start_time
        sleep_time = max(0.1, duration_seconds - elapsed)
        await asyncio.sleep(sleep_time)

        status = "LOST"
        pl = -float(stake_amount)
        raw_text = ""

        for _ in range(100):
            current_data = await page.evaluate(js_get_top)
            if current_data and current_data['fullText'] != old_trade_text:
                raw_text = current_data['fullText'].replace("\n", " ")
                t_text = current_data['text']

                if current_data['isWin'] or "+" in t_text:
                    status = "WON"
                    profit_match = re.search(r"\+\$?(\d+\.?\d*)", t_text)
                    pl = float(profit_match.group(1)) if profit_match else round(stake_amount * (payout_pct / 100.0), 2)
                elif "$0" in t_text or "0.00" in t_text:
                    status = "LOST"
                    pl = -float(stake_amount)
                else:
                    status = "TIE"
                    pl = 0.0

                balance_after_trade = await self._read_balance_after_trade()

                self._active_command = None
                self._active_payout = None

                return ExecutionResult(
                    status=status,
                    profit_loss=pl,
                    payout_percent=payout_pct,
                    balance_after_trade=balance_after_trade,
                    raw_outcome=raw_text,
                )
            await asyncio.sleep(0.1)

        balance_after_trade = await self._read_balance_after_trade()

        self._active_command = None
        self._active_payout = None

        return ExecutionResult(
            status=status,
            profit_loss=pl,
            payout_percent=payout_pct,
            balance_after_trade=balance_after_trade,
            raw_outcome="TIMEOUT",
        )

    async def get_account_mode(self):
        return "UNKNOWN"  # Not strictly needed since we just execute the switch aggressively.

    async def switch_account(self, mode: str):
        page = self._browser.page
        if page is None:
            raise RuntimeError("Browser not connected.")

        mode = mode.upper()
        
        try:
            # 1. Click the current balance to open the dropdown
            opener = page.locator(".balance-item--current, .balance-info-block").first
            await opener.wait_for(state="visible", timeout=5000)
            await opener.click(force=True)
            
            # Wait for dropdown animation
            await page.wait_for_timeout(1500)

            # 2. Select exactly based on user-provided HTML
            if mode == "REAL":
                target = page.locator(
                    "a.balance-item[data-type='real']"
                ).first
            else:
                target = page.locator(
                    "a.balance-item[data-type='demo']"
                ).first
                
            await target.wait_for(state="visible", timeout=5000)
            await target.click(force=True)
            
            # 3. Pocket Option is an SPA.
            # Do not require a full page navigation.
            try:
                await page.wait_for_timeout(2000)

                if page.is_closed():
                    raise RuntimeError("Browser page closed during account switch.")

                opener = page.locator(".balance-item--current, .balance-info-block").first
                await opener.wait_for(state="visible", timeout=5000)

            except Exception as exc:
                print(f"⚠️ [ModeSwitch] UI settle warning: {exc}", flush=True)
            
        except Exception as e:
            print(f"⚠️ [Worker] Non-fatal UI switch exception: {e}", flush=True)
            
        # ALWAYS return True so runtime_worker.py grabs the new balance!
        return True
