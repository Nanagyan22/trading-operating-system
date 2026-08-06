from tos.models.trade_eligibility import TradeEligibility


class TradeEligibilityEngine:

    def run(
        self,
        state,
    ):

        required = state.position.total_exposure

        #
        # During an active ExecutionSession the broker balance
        # is the source of truth.
        #
        if (
            state.execution_session is not None
            and state.execution_session.current_balance > 0
        ):

            available = state.execution_session.current_balance

        else:

            available = state.available_balance

        remaining = round(
            available - required,
            2,
        )

        reserve_ok = remaining >= 0

        if reserve_ok:

            return TradeEligibility(

                eligible=True,

                available_balance=available,

                required_capital=required,

                remaining_balance=remaining,

                reserve_protected=True,

                reason="Capital sufficient for worst-case M3.",

            )

        return TradeEligibility(

            eligible=False,

            available_balance=available,

            required_capital=required,

            remaining_balance=remaining,

            reserve_protected=False,

            reason="Insufficient capital for worst-case exposure.",

        )
