from tos.models.session_forecast import (
    SessionForecast,
)


class SessionForecastEngine:

    def run(self, state):

        trades = state.session_plan.expected_trades

        probability = (
            state.decision_snapshot.final_probability
        ) / 100.0

        wins = trades * probability

        losses = trades - wins

        avg_profit = state.position.m0 * 0.85

        expected_profit = wins * avg_profit

        expected_drawdown = losses * state.position.m0

        state.session_forecast = SessionForecast(

            expected_trades=trades,

            expected_wins=round(
                wins,
                2,
            ),

            expected_losses=round(
                losses,
                2,
            ),

            expected_profit=round(
                expected_profit,
                2,
            ),

            expected_drawdown=round(
                expected_drawdown,
                2,
            ),

            confidence=round(
                probability * 100,
                2,
            ),

        )

        return state
