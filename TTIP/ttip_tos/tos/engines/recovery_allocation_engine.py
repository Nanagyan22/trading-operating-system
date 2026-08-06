from tos.models.recovery_allocation import (
    RecoveryAllocation,
)


class RecoveryAllocationEngine:

    def run(self, state):

        debt = state.account.recovery_debt

        if debt <= 0:

            allocation = 0.0

            aggressive = False

        else:

            score = state.decision_snapshot.decision_score

            trades = max(
                1,
                state.session_plan.expected_trades
                -
                state.progress.trades_completed,
            )

            factor = score / 100.0

            allocation = round(

                debt

                / trades

                * factor,

                2,

            )

            aggressive = allocation > (
                state.session_budget.recovery_budget
                * 0.25
            )

        state.recovery_allocation = RecoveryAllocation(

            debt=round(debt, 2),

            recovery_this_trade=allocation,

            debt_after_trade=max(
                0.0,
                round(debt - allocation, 2),
            ),

            allocation_percent=round(
                allocation
                / max(debt, 1)
                * 100,
                2,
            ),

            aggressive=aggressive,

        )

        return state
