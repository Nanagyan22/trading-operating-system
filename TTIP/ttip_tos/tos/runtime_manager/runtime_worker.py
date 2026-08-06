from __future__ import annotations

import asyncio
import queue
import subprocess
import threading
import time

from tos.runtime_manager.account_runtime import AccountRuntime
from tos.runtime_manager.runtime_executor import RuntimeExecutor
from tos.runtime_manager.runtime_event import RuntimeEventType
# 🔥 ADDED THE MISSING IMPORT HERE
from tos.runtime_manager.runtime_request import RuntimeRequest


class RuntimeWorker:

    def __init__(self, runtime: AccountRuntime):
        self._runtime = runtime
        self._executor = RuntimeExecutor(dry_run=False)
        self._thread_running = False

    def start(self):
        self._thread_running = True
        thread = threading.Thread(
            target=self._run,
            daemon=True,
            name=f"runtime-{self._runtime.account_id}"
        )
        thread.start()

    def stop(self, timeout: float = 2.0):
        self._thread_running = False
        if hasattr(self, '_thread'):
            self._thread.join(timeout=timeout)

    def _update_database(self, account_id: int, balance: float, status: str):
        try:
            artisan_path = "/home/asus/Projects/trading-platform/trading-platform/artisan"
            result = subprocess.run(
                ["php", artisan_path, "trading:update-account", str(account_id), str(balance), status],
                capture_output=True, text=True, check=True
            )
            print(f"✅ [Worker] Laravel DB Updated: {result.stdout.strip()}", flush=True)
        except Exception as e:
            print(f"⚠️ [Worker] Database Update Failed: {e}", flush=True)

    def _run(self):
        loop = asyncio.new_event_loop()
        asyncio.set_event_loop(loop)

        while self._thread_running:
            try:
                if self._runtime.queue.empty():
                    time.sleep(0.1)
                    continue

                request = self._runtime.queue.pop()
                print(f"\n📦 [Worker {self._runtime.account_id}] Pulled new request from queue!", flush=True)

                # 🔥 100% VERIFIED LOGIC: Check exact object type based on our inspection!
                if isinstance(request, RuntimeRequest):
                    event_type = RuntimeEventType.SIGNAL
                else:
                    event_type = getattr(request, 'event_type', None)
                    if not event_type and isinstance(request, dict):
                        event_type_str = request.get("event_type", "UNKNOWN")
                        try:
                            event_type = RuntimeEventType(event_type_str)
                        except ValueError:
                            pass

                if event_type is None:
                    print(f"⚠️ [Worker] Unhandled Event Type: None (Raw request: {type(request)})", flush=True)
                    continue

                print(f"🚦 [Worker] Identified Request Type: {getattr(event_type, 'value', str(event_type))}", flush=True)

                if event_type == RuntimeEventType.SIGNAL:
                    loop.run_until_complete(self._executor.execute(self._runtime, request))

                elif event_type == RuntimeEventType.LOGIN_REQUEST:
                    loop.run_until_complete(self._handle_login(request))

                elif event_type == RuntimeEventType.SYNC_REQUEST:
                    loop.run_until_complete(self._handle_sync(request))

                elif event_type == RuntimeEventType.MODE_SWITCH_REQUEST:
                    loop.run_until_complete(self._handle_mode_switch(request))

                else:
                    print(f"⚠️ [Worker] Unhandled Event Type: {event_type}", flush=True)

            except Exception as e:
                print(f"❌ [Worker] Critical Loop Error: {str(e)}", flush=True)
                time.sleep(1)

        try:
            loop.run_until_complete(self._runtime.executor.disconnect())
        except Exception:
            pass
        finally:
            loop.close()

    async def _handle_login(self, request):
        account_id = self._runtime.account_id
        print(f"🌐 [Worker] Opening Browser for Account {account_id} Login...", flush=True)
        try:
            await self._runtime.executor.connect(
                account_id,
                mode="DEMO",
            )
            print("⏳ [Worker] Browser is open on your screen! Please log in within 3 minutes.", flush=True)
            await asyncio.sleep(180)
            if hasattr(self._runtime.executor, '_browser'):
                await self._runtime.executor._browser.save_session(self._runtime.executor._session_dir)
            self._update_database(account_id, 0.0, "verified")
            print("✅ [Worker] Login window closed. Session saved securely!", flush=True)
        except Exception as e:
            print(f"❌ [Worker] Login Error: {e}", flush=True)
            self._update_database(account_id, 0.0, "connection_error")
        finally:
            # Browser lifecycle is owned by AccountRuntime.
            # Keep the browser alive for subsequent requests.
            pass

    async def _handle_sync(self, request):
        account_id = self._runtime.account_id
        print(f"🔄 [Worker] Syncing balance for Account {account_id}...", flush=True)
        try:
            await self._runtime.executor.connect(
                account_id,
                mode="DEMO",
            )
            bal = await self._runtime.executor.sync_balance(account_id)
            print(f"💰 [Worker] Sync successful. Balance: {bal}", flush=True)
            self._update_database(account_id, bal, "verified")
        except Exception as e:
            print(f"❌ [Worker] Sync Error: {e}", flush=True)
            self._update_database(account_id, 0.0, "connection_error")
        finally:
            # Browser lifecycle is owned by AccountRuntime.
            # Keep the browser alive for subsequent requests.
            pass

    async def _handle_mode_switch(self, request):
        account_id = self._runtime.account_id
        mode = "DEMO"
        if getattr(request, "payload", None):
            mode = request.payload.get("target_mode", "DEMO")
            
        print(f"🔀 [Worker] Switching Account {account_id} to {mode}...", flush=True)
        try:
            await self._runtime.executor.connect(
                account_id,
                mode=mode,
            )
            await asyncio.sleep(2.0)
            print(f"🔄 [Worker] Grabbing new balance for {mode} mode...", flush=True)
            bal = await self._runtime.executor.sync_balance(account_id)
            print(f"💰 [Worker] Mode Switch complete. New Balance: {bal}", flush=True)
            self._update_database(account_id, bal, "verified")
        except Exception as e:
            print(f"❌ [Worker] Switch Error: {e}", flush=True)
            self._update_database(account_id, 0.0, "connection_error")
        finally:
            # Browser lifecycle is owned by AccountRuntime.
            # Keep the browser alive for subsequent requests.
            pass
