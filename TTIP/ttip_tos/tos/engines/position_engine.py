from tos.models.position_plan import PositionPlan


class PositionEngine:

    def run(
        self,
        state,
    ):

        #
        # During an ExecutionSession, always calculate from the
        # latest broker balance (source of truth).
        #
        if (
            state.execution_session is not None
            and state.execution_session.current_balance > 0
        ):

            balance = min(
                state.execution_session.current_balance,
                state.capital.tradable_balance,
            )

        else:

            balance = min(
                state.available_balance,
                state.capital.tradable_balance,
            )

        risk_percent = (
            state.allocation.final_risk_percent
        )

        multiplier = state.strategy.multiplier

        m0 = round(
            balance * risk_percent / 100,
            2,
        )

        m1 = round(
            m0 * multiplier,
            2,
        )

        m2 = round(
            m1 * multiplier,
            2,
        )

        m3 = round(
            m2 * multiplier,
            2,
        )

        state.position = PositionPlan(

            risk_percent=round(
                risk_percent,
                2,
            ),

            m0=m0,

            m1=m1,

            m2=m2,

            m3=m3,

            total_exposure=round(
                m0 + m1 + m2 + m3,
                2,
            ),

        )

        return state
