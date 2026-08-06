from tos.models.pre_trade_inspection import (
    PreTradeInspection,
)


class SimulatedInspectionEngine:

    def run(
        self,
        state,
    ):

        state.inspection = PreTradeInspection(

            broker_balance=state.account.balance,

            payout_percent=85.0,

            asset_available=True,

            market_open=True,

            seconds_to_entry=0,

            approved=True,

            reason="SIMULATION",

        )

        return state
