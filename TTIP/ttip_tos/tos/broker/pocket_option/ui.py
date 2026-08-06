from __future__ import annotations
import asyncio
import re
import time
from datetime import datetime, timedelta

from tos.services.broker_time_service import resolve_entry_time
from loguru import logger
from playwright.async_api import Page

class POSelectors:
    ASSET_DROPDOWN_BTN = ".current-symbol, span.current-symbol, a.current-symbol, div.current-symbol, .pair-holder, .asset-select, span[class*='current-symbol']"
    ASSET_SEARCH_INPUT = "input[type='text'], input[placeholder*='earch'], .search-field, .search-input"
    ASSET_LIST_ITEM = "span.alist__label, li.item, div.asset-item, .list-items .item, li.js-asset-item"
    PAYOUT_PCT = "div.value__val-start, .estimated-profit-block__percent"
    BTN_CALL = "span.switch-state-block__item:has-text('Buy'), span.switch-state-block__item:has-text('Call'), .btn-call"
    BTN_PUT = "span.switch-state-block__item:has-text('Sell'), span.switch-state-block__item:has-text('Put'), .btn-put"
    TRADES_SIDEBAR_BTN = "a.trades-button, div[data-tab='history'], a:has-text('Trades')"
    CLOSED_TRADES_TAB = "a:has-text('Closed'), a.flex-centered:has-text('Closed'), li[data-tab='closed']"


async def calculate_target_timestamp(page: Page, target_time_str: str) -> float:
    timing = resolve_entry_time(target_time_str)
    return timing.target_timestamp

async def select_asset(page: Page, target_asset: str) -> bool:

    clean_name = (
        target_asset.upper()
        .replace("/", "")
        .replace(" OTC", "")
        .replace(" ", "")
        .replace("_OTC", "")
        .replace("(OTC)", "")
        .replace("-OTC", "")
        .strip()
    )

    logger.debug(
        f"🔍 Selecting asset: '{target_asset}' (Searching for '{clean_name}', forcing OTC)"
    )

    try:

        dropdown = page.locator(
            POSelectors.ASSET_DROPDOWN_BTN
        ).first

        await dropdown.wait_for(
            state="attached",
            timeout=10000,
        )

        try:
            await dropdown.click(
                force=True,
                timeout=3000,
            )
        except Exception:
            await dropdown.evaluate(
                "el => el.click()"
            )

        await asyncio.sleep(1.0)

    except Exception as exc:

        logger.error(
            f"Could not open asset dropdown: {exc}"
        )

        return False

    try:

        try:

            box = page.locator(
                POSelectors.ASSET_SEARCH_INPUT
            ).first

            await box.wait_for(
                state="attached",
                timeout=3000,
            )

            await box.fill(clean_name)

        except Exception:

            await page.keyboard.type(
                clean_name,
                delay=100,
            )

        await asyncio.sleep(1.0)

    except Exception as exc:

        logger.error(
            f"Could not type asset name: {exc}"
        )

        return False

    try:

        if len(clean_name) == 6:

            regex = re.compile(
                rf"{clean_name[:3]}[/]?{clean_name[3:]}.*OTC",
                re.IGNORECASE,
            )

        else:

            regex = re.compile(
                rf"{clean_name}.*OTC",
                re.IGNORECASE,
            )

        results = await page.locator(
            POSelectors.ASSET_LIST_ITEM
        ).all()

        for result in results:

            if not await result.is_visible():
                continue

            text_content = await result.text_content()

            if (
                text_content
                and regex.search(text_content)
            ):

                logger.debug(
                    f"Matched asset item: '{text_content.strip()}'"
                )

                try:

                    await result.click(
                        force=True,
                        timeout=3000,
                    )

                except Exception:

                    await result.evaluate(
                        "el => el.click()"
                    )

                await asyncio.sleep(1.0)

                return True

        logger.warning(
            f"OTC asset not found using regex '{regex.pattern}'"
        )

        return False

    except Exception as exc:

        logger.error(
            f"Asset selection failed: {exc}"
        )

        return False


async def set_time(page: Page, duration_seconds: int) -> None:
    logger.debug(f"⚙️ Setting Duration to {duration_seconds}s...")
    try:
        target_tf = f"S{duration_seconds}" if duration_seconds < 60 else (f"M{duration_seconds // 60}" if duration_seconds % 60 == 0 else None)
        time_set_successfully = False

        if target_tf:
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

        if not time_set_successfully:
            time_formatted = f"{duration_seconds // 3600:02d}:{(duration_seconds % 3600) // 60:02d}:{duration_seconds % 60:02d}"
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
        #
        # Verify the broker actually accepted the duration.
        #
        expected_text = (
            f"00:{duration_seconds // 60:02d}:00"
            if duration_seconds % 60 == 0
            else None
        )

        if expected_text:

            verified = False

            for _ in range(20):

                try:

                    values = await page.locator(
                        "div.value__val"
                    ).all()

                    for div in values:

                        if not await div.is_visible():
                            continue

                        txt = (
                            await div.text_content()
                            or ""
                        ).strip()

                        if txt == expected_text:

                            verified = True
                            break

                    if verified:
                        break

                except Exception:
                    pass

                await asyncio.sleep(0.1)

            if not verified:

                raise RuntimeError(
                    f"Duration display verification failed. Expected {expected_text}."
                )

            #
            # Verify Pocket Option activated the requested timeframe.
            #
            active = False

            for _ in range(20):

                try:

                    active_items = await page.locator(
                        ".dops__timeframes-item.dops__timeframes-item--active"
                    ).all()

                    for item in active_items:

                        txt = (await item.text_content() or "").strip()

                        if txt == target_tf:

                            active = True
                            break

                    if active:
                        break

                except Exception:
                    pass

                await asyncio.sleep(0.1)

            if not active:

                raise RuntimeError(
                    f"Timeframe activation failed. Expected active {target_tf}."
                )

        await asyncio.sleep(0.3)
    except Exception as exc:
        raise RuntimeError(f"UI Time Setup Failed: {exc}")

async def set_stake(page: Page, stake: float) -> None:
    logger.debug(f"⚙️ Setting Stake to ${stake:.2f}...")

    try:
        value_divs = await page.locator("div.value__val").all()

        stake_div = None

        for div in value_divs:

            if not await div.is_visible():
                continue

            txt = (await div.text_content() or "").strip()

            if ":" in txt:
                continue

            if "%" in txt:
                continue

            stake_div = div
            break

        if stake_div is None:
            raise RuntimeError("Could not find the Stake input field.")

        await stake_div.click(force=True)
        await asyncio.sleep(0.1)

        await page.keyboard.press("End")

        for _ in range(8):
            await page.keyboard.press("Backspace")
            await page.keyboard.press("Delete")

        await page.keyboard.type(
            str(stake),
            delay=10,
        )

        await page.keyboard.press("Enter")

        await asyncio.sleep(0.1)

    except Exception as exc:
        raise RuntimeError(f"UI Stake Setup Failed: {exc}")


async def click_trade_button(page: Page, direction: str) -> None:
    direction_lower = direction.lower()
    logger.info(f"🎯 Executing physical click: {direction_lower.upper()}")
    try:
        target_selector = POSelectors.BTN_CALL if direction_lower in ("call", "buy", "up") else POSelectors.BTN_PUT if direction_lower in ("put", "sell", "down") else None
        if not target_selector: raise ValueError(f"Invalid direction: {direction}")
        
        await page.locator(target_selector).first.wait_for(state="attached", timeout=5000)
        btns = await page.locator(target_selector).all()

        for btn in btns:
            if await btn.is_visible():
                try: await btn.click(force=True, timeout=3000)
                except Exception: await btn.evaluate("el => el.click()")
                break
        await asyncio.sleep(0.2)
    except Exception as exc:
        raise RuntimeError(f"UI Button Click Failed for {direction}: {exc}")

async def scrape_payout_percentage(page: Page) -> float:
    payout_pct = 0.0
    try:
        pct_elements = await page.locator(POSelectors.PAYOUT_PCT).filter(has_text="%").all()
        for el in pct_elements:
            if await el.is_visible():
                txt = await el.text_content() or ""
                match = re.search(r'(\d+)', txt)
                if match:
                    payout_pct = float(match.group(1))
                    break
    except Exception as e:
        logger.debug(f"Could not scrape payout: {e}")
    return payout_pct
