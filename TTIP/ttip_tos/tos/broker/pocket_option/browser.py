"""
Pocket Option Browser Layer
- True Multi-Account Isolation
- Dynamic CDP Remote Debugging Ports
"""

from __future__ import annotations

import asyncio
import os
from pathlib import Path
from typing import Optional
from enum import Enum, auto

from playwright.async_api import (
    async_playwright,
    Browser,
    BrowserContext,
    Page,
    Playwright,
    TimeoutError as PlaywrightTimeoutError,
)


class BrowserState(Enum):
    NOT_STARTED = auto()
    LAUNCHING = auto()
    LOGIN_PENDING = auto()
    READY = auto()
    CLOSED = auto()
    FAILED = auto()


class POBrowserManager:

    def __init__(self):
        self.playwright: Optional[Playwright] = None
        self.browser: Optional[Browser] = None
        self.context: Optional[BrowserContext] = None
        self.page: Optional[Page] = None
        self.current_account_id = None
        self.current_asset = None
        self.current_duration = None

        # Phase 1 lifecycle state
        self.state = BrowserState.NOT_STARTED

        # Legacy flag (kept for compatibility during refactor)
        self.is_initialized = False

        self._lock = None

    async def _get_lock(self):
        if self._lock is None:
            self._lock = asyncio.Lock()
        return self._lock


    def _set_state(self, state: BrowserState):
        self.state = state
        print(f"[BrowserState] => {state.name}", flush=True)

    async def initialize(
        self,
        account_id: int,
        trading_url: str,
        session_dir: str,
        headless: bool = True,
        timeout_ms: int = 30000,
    ):
        lock = await self._get_lock()
        async with lock:
            print(
                f"[BrowserState] "
                f"initialized={self.is_initialized} "
                f"page_exists={self.page is not None} "
                f"page_closed={(self.page.is_closed() if self.page else 'N/A')} "
                f"current_account={self.current_account_id} "
                f"requested_account={account_id}",
                flush=True,
            )

            if (
                self.page
                and not self.page.is_closed()
                and self.current_account_id == account_id
                and self.state in (
                    BrowserState.LOGIN_PENDING,
                    BrowserState.READY,
                )
            ):
                print(
                    f"[BrowserState] ✅ Reusing browser ({self.state.name})",
                    flush=True,
                )
                return

            print("[BrowserState] 🔄 Creating new browser.", flush=True)
            self._set_state(BrowserState.LAUNCHING)

            if (
                self.page is None
                or self.page.is_closed()
                or (
                    self.current_account_id is not None
                    and self.current_account_id != account_id
                )
            ):
                print("[BrowserState] Cleaning up stale browser.", flush=True)
                await self.close_internal()
            else:
                print("[BrowserState] Keeping existing browser instance.", flush=True)

            Path(session_dir).mkdir(parents=True, exist_ok=True)

            if self.playwright is None:
                self.playwright = await async_playwright().start()

            cdp_port = 9200 + account_id

            print(f"🚀 [Account {account_id}] Launching Playwright. CDP Port -> {cdp_port}", flush=True)

            try:
                self.browser = await self.playwright.chromium.launch(
                    headless=headless,
                    timeout=15000,
                    args=[
                        "--disable-blink-features=AutomationControlled",
                        "--no-sandbox",
                        "--disable-dev-shm-usage",
                        f"--remote-debugging-port={cdp_port}",
                        "--remote-debugging-address=0.0.0.0"
                    ],
                )
            except Exception as e:
                print(f"❌ [Account {account_id}] CRASHED LAUNCHING BROWSER: {e}", flush=True)
                raise e

            session_file = os.path.join(session_dir, f"session_acc_{account_id}.json")
            context_options = {"viewport": {"width": 1366, "height": 768}}

            if os.path.exists(session_file):
                context_options["storage_state"] = session_file

            self.context = await self.browser.new_context(**context_options)
            self.page = await self.context.new_page()
            self.page.set_default_timeout(timeout_ms)

            attempts = 2
            last_error = None

            for attempt in range(attempts):
                try:
                    print(f"🌍 [Account {account_id}] Navigating to PocketOption...", flush=True)

                    await self.page.goto(
                        trading_url,
                        wait_until="domcontentloaded",
                        timeout=30000,
                    )

                    from .ui import POSelectors

                    dropdown = self.page.locator(
                        POSelectors.ASSET_DROPDOWN_BTN
                    ).first

                    login_inputs = self.page.locator(
                        "input[type='email'], input[type='password'], form input"
                    ).first

                    ui_ready = False

                    for _ in range(12):
                        try:
                            await dropdown.wait_for(
                                state="attached",
                                timeout=2500,
                            )

                            ui_ready = True
                            break

                        except PlaywrightTimeoutError:

                            if await login_inputs.count() > 0:
                                break

                            await self.page.wait_for_timeout(1000)

                    self.current_account_id = account_id

                    if ui_ready:

                        self.is_initialized = True
                        self._set_state(BrowserState.READY)

                        print(
                            f"✅ [Account {account_id}] Connection to PocketOption established!",
                            flush=True,
                        )

                        return

                    self._set_state(BrowserState.LOGIN_PENDING)

                    print(
                        f"⚠️ [Account {account_id}] Trading UI not found after waiting for initialization.",
                        flush=True,
                    )

                    print(
                        f"👉 Login using the existing browser: http://127.0.0.1:{cdp_port}",
                        flush=True,
                    )

                    return

                except Exception as exc:
                    last_error = exc
                    print(f"🔄 [Account {account_id}] Navigation Retry {attempt + 1}/{attempts}...", flush=True)
                    if attempt + 1 < attempts:
                        await self.page.wait_for_timeout(5000)

            raise last_error

    async def save_session(self, session_dir: str):
        if self.context and self.current_account_id is not None:
            await self.context.storage_state(
                path=os.path.join(session_dir, f"session_acc_{self.current_account_id}.json")
            )

    async def close(self):
        lock = await self._get_lock()
        async with lock:
            await self.close_internal()

    async def close_internal(self):
        try:
            if self.context:
                await self.context.close()
            if self.browser:
                await self.browser.close()
        finally:
            self.context = None
            self.browser = None
            self.page = None
            self.current_account_id = None
            self.current_asset = None
            self.current_duration = None
            self.is_initialized = False
            self._set_state(BrowserState.CLOSED)
