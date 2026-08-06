from tos.models.broker_result import BrokerResult


class ProductionBrokerAdapter:

    def __init__(self, executor):

        self._executor = executor

    async def sync_balance(
        self,
        account_id: int,
    ):

        return await self._executor.sync_account_balance(
            account_id,
        )

    async def execute(
        self,
        command,
    ):

        trade_id = await self._executor.execute_trade(

            trade_id=command.account_id,

            asset=command.pair,

            direction=command.direction,

            stake_amount=command.stake,

            duration_seconds=command.duration_seconds,

            trading_account_id=command.account_id,

            redis_client=None,

            target_time_str=command.entry_time,

            current_step=0,

            max_steps=0,

            mtg_multiplier=command.multiplier,

        )

        return BrokerResult(

            trade_id=trade_id,

            status="SUBMITTED",

            profit_loss=0.0,

            martingale_level=0,

        )
