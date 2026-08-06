from tos.models.session_objective import (
    SessionObjective,
)


class SessionObjectiveEngine:

    def run(self, state):

        target = state.session_plan.target_profit

        recovery = state.session_plan.recovery_budget

        drawdown = state.session_plan.reserve_required

        mission = "NORMAL"

        if state.account.recovery_debt > 0:

            mission = "RECOVERY"

        elif state.decision_snapshot.decision_score >= 95:

            mission = "ATTACK"

        state.session_objective = SessionObjective(

            target_profit=round(
                target,
                2,
            ),

            maximum_drawdown=round(
                drawdown,
                2,
            ),

            planned_losses=state.session_plan.planned_losses,

            recovery_target=round(
                recovery,
                2,
            ),

            completion_target=100.0,

            mission=mission,

        )

        return state
