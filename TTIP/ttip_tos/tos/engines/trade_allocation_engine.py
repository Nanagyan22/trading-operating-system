from tos.models.trade_allocation import (
    TradeAllocation,
)


class TradeAllocationEngine:

    def run(self, state):

        score = state.decision_snapshot.decision_score

        if score >= 95:

            base_risk = 3.00

        elif score >= 90:

            base_risk = 2.50

        elif score >= 80:

            base_risk = 2.00

        elif score >= 70:

            base_risk = 1.50

        else:

            base_risk = 1.00

        allocation_factor = round(
            score / 100.0,
            2,
        )

        recovery_factor = 1.00

        if state.recovery.active:

            recovery_factor = 0.75

        capital_factor = 1.00

        if not state.capital.safe_to_trade:

            capital_factor = 0.00

        final_risk = round(

            base_risk

            * allocation_factor

            * recovery_factor

            * capital_factor,

            2,

        )

        state.allocation = TradeAllocation(

            allocation_factor=allocation_factor,

            recovery_factor=recovery_factor,

            final_risk_percent=final_risk,

            explanation="Decision Score Allocation",

        )

        return state
