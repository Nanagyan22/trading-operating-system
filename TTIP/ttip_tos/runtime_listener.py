import asyncio
import json
import signal

import redis.asyncio as redis

from tos.runtime_manager.runtime_event_dispatcher import RuntimeEventDispatcher
from tos.runtime_manager.runtime_event_mapper import RuntimeEventMapper
from tos.runtime_manager.runtime_manager import RuntimeManager
from tos.runtime_manager.runtime_log_service import RuntimeLogService

CHANNEL = "ttip.runtime"

manager = RuntimeManager()
dispatcher = RuntimeEventDispatcher(manager)
mapper = RuntimeEventMapper()
logger = RuntimeLogService.instance()


async def main():
    client = redis.Redis(
        host="127.0.0.1",
        port=6379,
        decode_responses=True,
        health_check_interval=30,
        retry_on_timeout=True
    )

    pubsub = client.pubsub()
    pubsub.ping_interval = 30
    await pubsub.psubscribe(f"*{CHANNEL}*")

    print("=" * 80, flush=True)
    print("TTIP RUNTIME LISTENER (LIVE & CDP ENABLED)", flush=True)
    print("=" * 80, flush=True)
    print(f"Listening on: {CHANNEL}\n", flush=True)

    try:
        async for message in pubsub.listen():

            if message["type"] not in ["message", "pmessage"]:
                continue

            payload = json.loads(message["data"])
            event_type = payload.get("event_type")

            # ==========================================================
            # 🟢 FRONTEND COMMAND INTERCEPTORS
            # ==========================================================
            if event_type == "LOGIN_REQUEST":
                print(f"\n🔑 LOGIN INSTRUCTION RECEIVED FOR ACCOUNT {payload.get('account_id')}", flush=True)
                logger.write(
                    account_id=payload.get("account_id"),
                    component="RuntimeListener",
                    message="User requested CDP remote login access.",
                    details=payload
                )
                event = mapper.map(payload)
                dispatcher.dispatch(event)
                continue

            if event_type == "MODE_SWITCH_REQUEST":
                target_mode = payload.get("target_mode", "UNKNOWN")
                print(f"\n🔄 MODE SWITCH INSTRUCTION: ACCOUNT {payload.get('account_id')} -> {target_mode}", flush=True)
                logger.write(
                    account_id=payload.get("account_id"),
                    component="RuntimeListener",
                    message=f"Frontend requested account switch to {target_mode}.",
                    details=payload
                )
                event = mapper.map(payload)
                dispatcher.dispatch(event)
                continue

            # ==========================================================
            # 🔵 STANDARD TRADE SIGNAL PROCESSING
            # ==========================================================
            print("\n" + "=" * 80, flush=True)
            print("MESSAGE RECEIVED", flush=True)
            print("=" * 80, flush=True)

            print("Account :", payload.get("account_id"), flush=True)
            print("User    :", payload.get("user_id"), flush=True)
            print("Pair    :", payload.get("pair", "N/A"), flush=True)
            print("Entry   :", payload.get("entry_time", "N/A"), flush=True) # <-- ADDED THIS
            print("Mode    :", payload.get("runtime_mode"), flush=True)
            print("Source  :", payload.get("source"), flush=True)

            event = mapper.map(payload)

            logger.write(
                account_id=event.account_id,
                component="RuntimeListener",
                message=f"Received {getattr(event.event_type, 'value', str(event.event_type))}",
                details=payload,
            )

            dispatcher.dispatch(event)

            logger.write(
                account_id=event.account_id,
                component="RuntimeDispatcher",
                message="Event dispatched",
            )

            print("\n" + "=" * 80, flush=True)
            print("DISPATCH COMPLETE", flush=True)
            print("=" * 80, flush=True)

            print("Account :", event.account_id, flush=True)
            print("Event   :", getattr(event.event_type, "value", str(event.event_type)), flush=True)

            if getattr(event, "signal", None):
                print("Pair    :", getattr(event.signal, "pair", "N/A"), flush=True)

            print("Status  : ACCEPTED\n", flush=True)

    except asyncio.CancelledError:
        # This safely catches the cancellation when we restart the service
        print("\n🛑 SIGTERM Caught: Safely winding down event loop...", flush=True)
    except Exception as e:
        print(f"\n❌ Unexpected Error in listener loop: {e}", flush=True)
    finally:
        # This block runs NO MATTER WHAT. It ensures Playwright and Redis close cleanly.
        print("🧹 Cleaning up connections...", flush=True)
        await pubsub.close()
        await client.aclose()
        if hasattr(manager, 'shutdown'):
            try:
                await manager.shutdown()
            except Exception:
                pass
        print("✅ Shutdown complete. Exiting gracefully.", flush=True)


# ==========================================================
# SAFE TASK CANCELLATION HANDLER
# ==========================================================
def ask_exit(main_task):
    """Triggers an asyncio.CancelledError in the main loop instead of sys.exit()"""
    main_task.cancel()


if __name__ == "__main__":
    loop = asyncio.new_event_loop()
    asyncio.set_event_loop(loop)

    # Create the main program task
    main_task = loop.create_task(main())

    # Catch systemd restart/stop commands and safely cancel the task
    for sig in (signal.SIGINT, signal.SIGTERM):
        loop.add_signal_handler(sig, ask_exit, main_task)

    try:
        loop.run_until_complete(main_task)
    except asyncio.CancelledError:
        pass
    finally:
        loop.close()
