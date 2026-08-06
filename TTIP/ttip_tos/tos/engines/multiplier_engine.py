class MultiplierEngine:

    def run(self, state):

        score = state.decision_snapshot.decision_score

        if score >= 95:

            multiplier = 2.00

        elif score >= 90:

            multiplier = 2.10

        elif score >= 80:

            multiplier = 2.20

        elif score >= 70:

            multiplier = 2.30

        else:

            multiplier = 2.50

        state.strategy.multiplier = multiplier

        return state
