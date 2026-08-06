from __future__ import annotations

from uuid import uuid4

from tos.broker.broker_adapter import BrokerAdapter
from tos.models.execution_session import (
    ExecutionSession,
    ExecutionSessionState,
)
from tos.models.runtime_account import RuntimeAccount
from tos.runtime.trading_state import TradingState
from tos.services.cockpit_publisher import CockpitPublisher
from tos.services.execution_service import ExecutionService
from tos.services.tos import TradingOperatingSystem

from .account_runtime import AccountRuntime
from .runtime_request import RuntimeRequest


class RuntimeExecutor:

    def __init__(
        self,
        dry_run: bool = False,
        force_execution: bool = False,
    ):

        self._force_execution = force_execution

        self._execution = ExecutionService(
            dry_run=False,
        )

        self._publisher = CockpitPublisher()

    async def execute(
        self,
        runtime: AccountRuntime,
        request: RuntimeRequest,
    ):

        adapter = BrokerAdapter(
            executor=runtime.executor,
        )

        tos = TradingOperatingSystem(
            runtime_controller=runtime.controller,
            broker=adapter,
        )

        print("\n" + "=" * 80, flush=True)
        print(
            f"🚀 PIPELINE START: Executing Request for Account {runtime.account_id}",
            flush=True,
        )
        print("=" * 80, flush=True)

        try:

            state = TradingState(
                account=runtime.account,
                runtime_account=RuntimeAccount(
                    account_id=runtime.account_id,
                ),
                signal=request.signal,
            )

            state.execution_session = ExecutionSession(
                session_id=str(uuid4()),
                state=ExecutionSessionState.CREATED,
                current_level=0,
                current_balance=0.0,
                current_stake=0.0,
                current_entry_time=state.signal.entry_time,
                last_message="Signal accepted.",
            )

            state.execution_session.transition(
                ExecutionSessionState.PREPARING,
                "Preparing execution pipeline.",
            )

            self._publisher.publish(runtime, state)

            print(
                "[1] TradingOperatingSystem.initialize() -> Loading analytics...",
                flush=True,
            )
            state = tos.initialize(state)

            print(
                "[2] PocketOptionExecutor.sync_balance() -> Fetching broker balance...",
                flush=True,
            )

            broker_balance = await runtime.executor.sync_balance(
                account_id=runtime.account_id,
            )

            state.execution_session.current_balance = broker_balance

            print(
                f"    ↳ Broker Balance: {broker_balance}",
                flush=True,
            )

            print(
                "[3] TradingOperatingSystem.synchronize_account() -> Updating AccountState...",
                flush=True,
            )

            state = tos.synchronize_account(
                state,
                broker_balance,
            )

            print(
                "[4] TradingOperatingSystem.run_pipeline() -> Computing live state...",
                flush=True,
            )

            state = tos.run_pipeline(state)

            print(
                f"[5] PocketOptionExecutor.precheck_asset() -> Verifying {state.signal.pair}...",
                flush=True,
            )

            asset_available, payout = await runtime.executor.precheck_asset(
                account_id=runtime.account_id,
                asset=state.signal.pair,
            )

            print(
                f"    ↳ Asset Available: {asset_available} | Payout: {payout}%",
                flush=True,
            )

            print(
                "[6] TradingOperatingSystem.inspect_trade() -> Applying policy thresholds...",
                flush=True,
            )

            state = tos.inspect_trade(
                state,
                broker_balance=broker_balance,
                payout_percent=payout,
                asset_available=asset_available,
                market_open=True,
            )

            print(
                "[7] TradingOperatingSystem.authorize() -> Final pre-trade decision...",
                flush=True,
            )

            state = tos.authorize(state)

            if self._force_execution:

                from tos.models.final_decision import FinalDecision

                print(
                    "⚠️ FORCE EXECUTION ENABLED (TEST ONLY)",
                    flush=True,
                )

                state.final_decision = FinalDecision(
                    approved=True,
                    score=100.0,
                    reason="MANUAL EXECUTION TEST",
                )

            print(
                f"    ↳ Authorization Status: {getattr(state,'final_decision','UNKNOWN')}",
                flush=True,
            )

            if state.final_decision.approved:

                current = (
                    state.timeline.current()
                    if state.timeline
                    else None
                )

                if current:

                    state.execution_session.current_level = current.level
                    state.execution_session.current_stake = current.stake
                    state.execution_session.current_entry_time = current.timestamp

                state.execution_session.transition(
                    ExecutionSessionState.WAITING_FOR_ENTRY,
                    "Timeline armed.",
                )

            else:

                state.execution_session.transition(
                    ExecutionSessionState.STOPPED,
                    state.final_decision.reason,
                )

            self._publisher.publish(runtime, state)

            print(
                "[9] ExecutionService.execute() -> Sending to Broker Engine...",
                flush=True,
            )

            state = await self._execution.execute(
                tos,
                state,
            )

            self._publisher.publish(runtime, state)

            runtime.state = state
            runtime.touch()

            print("\n" + "=" * 80, flush=True)
            print("✅ PIPELINE COMPLETE", flush=True)
            print("=" * 80, flush=True)
            print(
                f"Pair            : {getattr(state.signal,'pair','N/A')}",
                flush=True,
            )
            print(
                f"Direction       : {getattr(state.signal,'direction','N/A')}",
                flush=True,
            )
            print(
                f"Final Decision  : {getattr(state,'final_decision','N/A')}",
                flush=True,
            )
            print(
                f"Broker Result   : {getattr(state,'broker_result','N/A')}",
                flush=True,
            )
            print("=" * 80 + "\n", flush=True)

            return state

        except Exception as exc:

            print(
                f"\n❌ PIPELINE ERROR: {exc}",
                flush=True,
            )

            raise

        finally:

            print(
                "[11] TradingOperatingSystem.close() -> Releasing resources.",
                flush=True,
            )

            await tos.close()
