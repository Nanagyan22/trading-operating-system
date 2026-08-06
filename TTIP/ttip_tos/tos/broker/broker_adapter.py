from tos.broker.pocket_option.executor import PocketOptionExecutor
from tos.models.broker_result import BrokerResult
from tos.models.trade_command import TradeCommand


class BrokerAdapter:

    def __init__(self, executor: PocketOptionExecutor = None):

        self._owns_executor = executor is None

        self._executor = executor or PocketOptionExecutor()


    async def prepare_trade(
        self,
        command: TradeCommand,
    ) -> None:

        await self._executor.prepare_trade(
            command,
        )


    def clear_prepared_trade(
        self,
    ) -> None:

        self._executor.clear_prepared_trade()

    async def submit_prepared_trade(
        self,
    ) -> float:

        return await self._executor.submit_prepared_trade()

    async def wait_for_outcome(
        self,
        *,
        duration_seconds: int,
        stake_amount: float,
        payout_pct: float,
    ):

        return await self._executor.wait_for_outcome(
            duration_seconds=duration_seconds,
            stake_amount=stake_amount,
            payout_pct=payout_pct,
        )



    async def settle_prepared_trade(
        self,
        command: TradeCommand,
        payout: float,
    ) -> BrokerResult:

        outcome = await self.wait_for_outcome(
            duration_seconds=command.duration_seconds,
            stake_amount=command.stake,
            payout_pct=payout,
        )

        return BrokerResult(

            trade_id=command.account_id,

            status=outcome.status,

            profit_loss=outcome.profit_loss,

            balance_after_trade=outcome.balance_after_trade,

            payout_percent=outcome.payout_percent,

            martingale_level=command.timeline.current().level
            if hasattr(command, "timeline")
            else 0,

            broker_reference=None,

        )

    async def execute_prepared(
        self,
        command: TradeCommand,
    ) -> BrokerResult:

        payout = await self.submit_prepared_trade()

        return await self.settle_prepared_trade(
            command,
            payout,
        )

    async def execute(
        self,
        command: TradeCommand,
    ) -> BrokerResult:

        payout = await self._executor.execute_order(

            account_id=command.account_id,

            pair=command.pair,

            direction=command.direction,

            stake=command.stake,

            duration_seconds=command.duration_seconds,

            entry_time=command.entry_time,

        )

        outcome = await self._executor.wait_for_outcome(

            duration_seconds=command.duration_seconds,

            stake_amount=command.stake,

            payout_pct=payout,

        )

        return BrokerResult(

            trade_id=command.account_id,

            status=outcome.status,

            profit_loss=outcome.profit_loss,

            balance_after_trade=outcome.balance_after_trade,

            payout_percent=outcome.payout_percent,

            martingale_level=command.timeline.current().level
            if hasattr(command, "timeline")
            else 0,

            broker_reference=None,

        )

    async def disconnect(self):

        if self._owns_executor:
            await self._executor.disconnect()
