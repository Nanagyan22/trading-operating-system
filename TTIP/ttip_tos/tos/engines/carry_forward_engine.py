from math import ceil

from tos.models.carry_forward_plan import (
    CarryForwardPlan,
)


class CarryForwardEngine:

    def run(self, state):

        debt = state.account.recovery_debt

        recovery_rate = max(
            1.0,
            state.session_plan.recovery_budget,
        )

        active = debt > 0

        sessions = 0

        if active:

            sessions = ceil(
                debt / recovery_rate
            )

        state.carry_forward = CarryForwardPlan(

            current_debt=round(
                debt,
                2,
            ),

            carry_forward=round(
                debt,
                2,
            ),

            next_session_target=round(
                min(
                    debt,
                    recovery_rate,
                ),
                2,
            ),

            estimated_sessions=sessions,

            active=active,

        )

        return state
