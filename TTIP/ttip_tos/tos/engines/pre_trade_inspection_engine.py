from tos.models.pre_trade_inspection import PreTradeInspection
from tos.services.broker_time_service import resolve_entry_time


class PreTradeInspectionEngine:

    def run(
        self,
        state,
        broker_balance: float,
        payout_percent: float,
        asset_available: bool,
        market_open: bool,
    ):
        minimum_payout = state.decision_snapshot.policy.minimum_payout

        timing = resolve_entry_time(state.signal.entry_time)

        exposure = state.position.total_exposure

        approved = (
            not timing.expired
            and broker_balance >= exposure
            and payout_percent >= minimum_payout
            and asset_available
            and market_open
        )

        if timing.expired:
            reason = "Signal entry time has expired."
        elif not asset_available:
            reason = "Asset unavailable."
        elif not market_open:
            reason = "Market closed."
        elif payout_percent < minimum_payout:
            reason = (
                f"Payout below policy minimum ({minimum_payout}%)."
            )
        elif broker_balance < exposure:
            reason = "Insufficient broker balance."
        else:
            reason = "READY"

        state.inspection = PreTradeInspection(
            broker_balance=round(broker_balance, 2),
            payout_percent=round(payout_percent, 2),
            asset_available=asset_available,
            market_open=market_open,
            seconds_to_entry=timing.seconds_until_target,
            approved=approved,
            reason=reason,
        )

        return state
