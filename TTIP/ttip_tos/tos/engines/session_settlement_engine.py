from tos.models.session_settlement import (
    SessionSettlement,
)


class SessionSettlementEngine:

    def run(self, state):

        target = state.session_plan.target_profit

        profit = state.progress.current_profit

        debt = state.account.recovery_debt

        carry = debt > 0

        success = (

            profit >= target

            and

            debt <= 0

        )

        if success:

            summary = (
                "Session target achieved."
            )

        elif carry:

            summary = (
                "Carry forward recovery required."
            )

        else:

            summary = (
                "Session finished below target."
            )

        state.session_settlement = SessionSettlement(

            completed=True,

            target_profit=round(
                target,
                2,
            ),

            actual_profit=round(
                profit,
                2,
            ),

            remaining_debt=round(
                debt,
                2,
            ),

            carry_forward=carry,

            successful=success,

            summary=summary,

        )

        return state
