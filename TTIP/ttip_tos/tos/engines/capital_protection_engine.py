from tos.models.capital_protection import (
    CapitalProtection,
)


class CapitalProtectionEngine:

    def run(
        self,
        state,
    ):

        reserve = state.session_plan.reserve_required

        #
        # During an ExecutionSession always use the latest
        # broker balance as the source of truth.
        #
        if (
            state.execution_session is not None
            and state.execution_session.current_balance > 0
        ):

            available = state.execution_session.current_balance

        else:

            available = state.available_balance

        tradable = max(
            0.0,
            available - reserve,
        )

        ratio = 0.0

        if available > 0:

            ratio = reserve / available * 100

        safe = tradable > 0

        state.capital = CapitalProtection(

            protected_balance=round(
                reserve,
                2,
            ),

            tradable_balance=round(
                tradable,
                2,
            ),

            reserve_ratio=round(
                ratio,
                2,
            ),

            safe_to_trade=safe,

            reason=(
                "Capital protected."
                if safe
                else
                "Reserve exhausted."
            ),

        )

        return state
