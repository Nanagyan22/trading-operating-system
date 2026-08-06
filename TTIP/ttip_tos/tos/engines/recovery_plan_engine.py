from tos.models.recovery_plan import (
    RecoveryPlan,
)


class RecoveryPlanEngine:

    def run(self, state):

        debt = state.recovery.remaining

        budget = state.session_plan.recovery_budget

        trades = state.session_plan.expected_trades

        remaining = max(
            1,
            trades
            -
            state.account.session_profit,
        )

        recover = round(

            debt / remaining,

            2,

        )

        aggressive = recover > budget * 0.25

        state.recovery_plan = RecoveryPlan(

            debt=round(
                debt,
                2,
            ),

            recover_next_trade=recover,

            remaining_budget=round(
                budget,
                2,
            ),

            trades_remaining=remaining,

            aggressive=aggressive,

        )

        return state
