from tos.models.session_plan import SessionPlan


class SessionPlanningEngine:

    def run(self, state):

        balance = state.available_balance

        probability = (
            state.decision_snapshot.final_probability
        )

        reserve_percent = 25.0

        if probability >= 95:

            reserve_percent = 20.0

        elif probability >= 90:

            reserve_percent = 25.0

        elif probability >= 80:

            reserve_percent = 30.0

        else:

            reserve_percent = 40.0

        reserve = balance * reserve_percent / 100

        planned_losses = 2

        maximum_losses = 3

        target_profit = balance * 0.05

        recovery_budget = reserve * 0.50

        state.session_plan = SessionPlan(

            expected_trades=12,

            planned_losses=planned_losses,

            maximum_losses=maximum_losses,

            historical_win_rate=probability,

            reserve_required=round(
                reserve,
                2,
            ),

            recovery_budget=round(
                recovery_budget,
                2,
            ),

            target_profit=round(
                target_profit,
                2,
            ),

            worst_case_exposure=round(
                reserve + recovery_budget,
                2,
            ),

        )

        return state
