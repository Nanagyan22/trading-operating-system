import asyncio
from datetime import datetime

from tos.broker.pocket_option.executor import PocketOptionExecutor
from tos.models.account_state import AccountState
from tos.models.runtime_signal import RuntimeSignal
from tos.runtime_manager.account_runtime import AccountRuntime
from tos.runtime_manager.runtime_executor import RuntimeExecutor
from tos.runtime_manager.runtime_request import RuntimeRequest
from tos.services.runtime_controller import RuntimeController

# ------------------------------------------------------------------
# SAFETY SWITCH
# ------------------------------------------------------------------
# True  = Never place a trade
# False = Execute live broker order
# ------------------------------------------------------------------
DRY_RUN = True


async def main():

    executor = PocketOptionExecutor(

        trading_url="https://pocketoption.com/en/cabinet/demo-quick-high-low/",

        session_dir="/home/asus/Projects/trading-platform/trading-platform/trading_backend/sessions",

        headless=False,

    )

    runtime = AccountRuntime(
        account_id=1,
        controller=RuntimeController(),
        executor=executor,
        account=AccountState(
            balance=400,
            reserved_capital=100,
            recovery_debt=0,
            session_profit=0,
            daily_profit=0,
        )
    )

    request = RuntimeRequest(
        account_id=1,
        signal=RuntimeSignal(
            pair="EUR/USD",
            direction="BUY",
            duration_seconds=60,
            entry_time="10:00:00",
            session="MORNING",
            live=False,
        ),
        received_at=datetime.utcnow(),
        source="main_integration_harness",
    )

    runner = RuntimeExecutor(dry_run=DRY_RUN)

    print("=" * 100)
    print("TTIP PRODUCTION INTEGRATION HARNESS")
    print(f"DRY RUN: {DRY_RUN}")
    print("=" * 100)
    print()

    try:

        state = await runner.execute(runtime, request)

        print("=" * 100)
        print("EXECUTION COMPLETE")
        print("=" * 100)
        print()
        print("Final Decision:", state.final_decision)
        print("Broker Result:", state.broker_result)
        print()

    finally:

        await executor.disconnect()


if __name__ == "__main__":

    asyncio.run(main())
