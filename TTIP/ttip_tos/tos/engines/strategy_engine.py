from tos.models.strategy_state import StrategyState


class StrategyEngine:

    def run(self, state):

        score = state.decision_snapshot.decision_score

        recommendation = (
            state.decision_snapshot.recommendation
        )

        if recommendation == "ATTACK":

            factor = 1.20

        elif recommendation == "TRADE":

            factor = 1.00

        elif recommendation == "TRADE_WITH_CARE":

            factor = 0.75

        elif recommendation == "LIMIT":

            factor = 0.50

        else:

            factor = 0.00

        state.strategy = StrategyState(

            mode=recommendation,

            risk_level=state.decision_snapshot.risk_level,

            position_factor=factor,

            multiplier=2.20,

            max_martingale=3,

        )

        return state
