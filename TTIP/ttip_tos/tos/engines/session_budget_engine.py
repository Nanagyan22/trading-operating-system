from tos.models.session_budget import (
    SessionBudget,
)


class SessionBudgetEngine:

    def run(self, state):

        tradable = state.capital.tradable_balance

        reserve = state.capital.protected_balance

        recovery = state.session_plan.recovery_budget

        attack = max(
            0.0,
            tradable - recovery,
        )

        state.session_budget = SessionBudget(

            total_budget=round(
                tradable,
                2,
            ),

            reserve_budget=round(
                reserve,
                2,
            ),

            recovery_budget=round(
                recovery,
                2,
            ),

            attack_budget=round(
                attack,
                2,
            ),

            remaining_budget=round(
                tradable,
                2,
            ),

        )

        return state
