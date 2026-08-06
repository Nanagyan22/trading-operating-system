from tos.models.execution_strategy import (
    ExecutionStrategy,
)


class ExecutionStrategyEngine:

    def run(self, state):

        score = state.decision_snapshot.decision_score

        debt = state.account.recovery_debt

        if debt > 0:

            mode = "RECOVERY"

            attack = 0.80

        elif score >= 95:

            mode = "ATTACK"

            attack = 1.30

        elif score >= 90:

            mode = "NORMAL"

            attack = 1.00

        elif score >= 80:

            mode = "CAUTIOUS"

            attack = 0.75

        else:

            mode = "DEFENSIVE"

            attack = 0.50

        allocation = score / 100.0

        risk = round(

            attack

            *

            allocation

            *

            2.50,

            2,

        )

        state.strategy_plan = ExecutionStrategy(

            mode=mode,

            attack_factor=round(
                attack,
                2,
            ),

            allocation_factor=round(
                allocation,
                2,
            ),

            final_risk_percent=risk,

            explanation="Unified execution strategy.",

        )

        return state
