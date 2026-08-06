from tos.models.trade_consumption import (
    TradeConsumption,
)


class TradeConsumptionEngine:

    def run(self, state):

        stake = state.position.m0

        remaining = max(
            0.0,
            state.session_budget.remaining_budget
            - stake,
        )

        used = 0.0

        if state.session_budget.total_budget > 0:

            used = (

                (
                    state.session_budget.total_budget
                    - remaining
                )

                /

                state.session_budget.total_budget

            ) * 100

        state.trade_consumption = TradeConsumption(

            stake=round(
                stake,
                2,
            ),

            remaining_budget=round(
                remaining,
                2,
            ),

            budget_used_percent=round(
                used,
                2,
            ),

            safe=remaining > 0,

        )

        return state
