from tos.models.martingale_plan import (
    MartingalePlan,
)


class DynamicMartingaleEngine:

    def run(
        self,
        state,
    ):

        #
        # PositionEngine has already recalculated the position using
        # the latest broker balance held by ExecutionSession.
        #
        base = state.position.m0

        multiplier = state.strategy.multiplier

        level = state.strategy.max_martingale

        if state.recovery.active:

            multiplier *= 0.95

        if state.strategy_plan.mode == "DEFENSIVE":

            multiplier *= 0.90

        elif state.strategy_plan.mode == "CAUTIOUS":

            multiplier *= 0.95

        elif state.strategy_plan.mode == "ATTACK":

            multiplier *= 1.05

        m0 = round(base, 2)

        m1 = round(m0 * multiplier, 2)

        m2 = round(m1 * multiplier, 2)

        m3 = round(m2 * multiplier, 2)

        total = round(
            m0 + m1 + m2 + m3,
            2,
        )

        state.martingale = MartingalePlan(

            enabled=True,

            multiplier=round(
                multiplier,
                2,
            ),

            maximum_level=level,

            m0=m0,

            m1=m1,

            m2=m2,

            m3=m3,

            total_exposure=total,

            reason="Dynamic martingale computed from latest broker balance.",

        )

        #
        # Keep the current execution step synchronized with the
        # recalculated martingale plan.
        #
        if state.execution_session is not None:

            level = state.execution_session.current_level

            if level == 0:
                state.execution_session.current_stake = m0
            elif level == 1:
                state.execution_session.current_stake = m1
            elif level == 2:
                state.execution_session.current_stake = m2
            elif level == 3:
                state.execution_session.current_stake = m3

        return state
