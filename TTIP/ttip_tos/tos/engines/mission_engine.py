from tos.models.mission_state import MissionState


class MissionEngine:

    def run(self, state):

        completed = state.progress.trades_completed

        expected = max(
            1,
            state.session_plan.expected_trades,
        )

        progress = round(
            completed / expected * 100,
            2,
        )

        if progress >= 100:

            status = "COMPLETE"

        elif progress >= 75:

            status = "FINAL PHASE"

        elif progress >= 50:

            status = "ACTIVE"

        else:

            status = "STARTING"

        state.mission = MissionState(

            objective=state.session_objective.mission,

            progress=progress,

            expected_completion=100.0,

            status=status,

        )

        return state
