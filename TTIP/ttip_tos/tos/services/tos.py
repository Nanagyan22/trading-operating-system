from tos.broker.broker_adapter import BrokerAdapter
from tos.engines.account_engine import AccountEngine
from tos.engines.account_sync_engine import AccountSyncEngine
from tos.engines.final_decision_engine import FinalDecisionEngine
from tos.engines.pre_trade_inspection_engine import PreTradeInspectionEngine
from tos.models.execution_session import ExecutionSessionState
from tos.runtime.trading_state import TradingState
from tos.services.analytics_gateway import AnalyticsGateway
from tos.services.execution_gate import ExecutionGate
from tos.services.pipeline import Pipeline
from tos.services.runtime_controller import RuntimeController
from tos.services.trade_command_builder import TradeCommandBuilder


class TradingOperatingSystem:

    def __init__(
        self,
        gateway=None,
        broker=None,
        runtime_controller=None,
    ):

        self.gateway = gateway or AnalyticsGateway()

        self.account = AccountEngine()

        self.pipeline = Pipeline()

        self.account_sync = AccountSyncEngine()

        self.precheck = PreTradeInspectionEngine()

        self.final = FinalDecisionEngine()

        self.builder = TradeCommandBuilder()

        self.broker = broker or BrokerAdapter()

        self.runtime = runtime_controller or RuntimeController()

        self.execution_gate = ExecutionGate(
            self.runtime,
        )

    def initialize(
        self,
        state: TradingState,
    ):

        if state.execution_session:

            state.execution_session.transition(
                ExecutionSessionState.PREPARING,
                "Loading analytics.",
            )

        runtime = self.gateway.load_runtime(
            state.signal,
        )

        state.analytics_snapshot = runtime.report
        state.decision_snapshot = runtime.decision

        return state

    def run(
        self,
        state: TradingState,
    ):

        state = self.initialize(state)

        state = self.pipeline.run(state)

        return state

    def run_pipeline(
        self,
        state: TradingState,
    ):

        state = self.pipeline.run(state)

        if (
            state.execution_session
            and state.timeline
            and state.timeline.current()
        ):

            current = state.timeline.current()

            state.execution_session.current_level = current.level
            state.execution_session.current_stake = current.stake
            state.execution_session.current_entry_time = current.timestamp

        return state

    #
    # Initial synchronization before M0.
    #
    def synchronize_account(
        self,
        state,
        broker_balance,
    ):

        return self.account_sync.run(
            state,
            broker_balance,
        )

    #
    # Fast recalculation used by ExecutionSession after
    # every broker result.
    #
    def recalculate_after_execution(
        self,
        state,
        broker_balance,
    ):

        state = self.account_sync.run(
            state,
            broker_balance,
        )

        #
        # Only dynamic financial engines.
        # Analytics are intentionally NOT rerun.
        #
        state = self.pipeline.run(
            state,
        )

        return state

    def inspect_trade(
        self,
        state,
        broker_balance,
        payout_percent,
        asset_available,
        market_open=True,
    ):

        return self.precheck.run(
            state,
            broker_balance=broker_balance,
            payout_percent=payout_percent,
            asset_available=asset_available,
            market_open=market_open,
        )

    def authorize(
        self,
        state,
    ):

        state = self.final.run(
            state,
        )

        return state

    def execution_decision(self):

        return self.execution_gate.authorize()

    def build_trade_command(
        self,
        state,
    ):

        if state.final_decision is None:

            raise RuntimeError(
                "FinalDecisionEngine has not been executed."
            )

        if not state.final_decision.approved:

            raise RuntimeError(
                f"Trade rejected: {state.final_decision.reason}"
            )

        return self.builder.build(
            state,
        )


    def build_trade_command_from_event(
        self,
        state,
        event,
    ):

        if state.final_decision is None:

            raise RuntimeError(
                "FinalDecisionEngine has not been executed."
            )

        if not state.final_decision.approved:

            raise RuntimeError(
                f"Trade rejected: {state.final_decision.reason}"
            )

        return self.builder.build_from_event(
            state,
            event,
        )


    async def prepare_trade(
        self,
        command,
    ):

        await self.broker.prepare_trade(
            command,
        )


    def clear_prepared_trade(
        self,
    ):

        self.broker.clear_prepared_trade()

    async def submit_prepared_trade(
        self,
    ):

        return await self.broker.submit_prepared_trade()

    async def wait_for_outcome(
        self,
        *,
        duration_seconds,
        stake_amount,
        payout_pct,
    ):

        return await self.broker.wait_for_outcome(
            duration_seconds=duration_seconds,
            stake_amount=stake_amount,
            payout_pct=payout_pct,
        )



    async def settle_prepared_trade(
        self,
        command,
        payout,
    ):

        return await self.broker.settle_prepared_trade(
            command,
            payout,
        )

    async def execute_prepared(
        self,
        command,
    ):

        return await self.broker.execute_prepared(
            command,
        )

    async def execute(
        self,
        command,
    ):

        return await self.broker.execute(
            command,
        )

    async def close(self):

        await self.broker.disconnect()

        self.gateway.close()
