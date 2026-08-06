class AdaptiveRecoveryEngine:

    def run(self, state):

        if not state.recovery.active:

            state.recovery_plan.recover_next_trade = 0.0

            return state

        probability = (
            state.decision_snapshot.final_probability
        )

        score = (
            state.decision_snapshot.decision_score
        )

        factor = 1.0

        if probability >= 95 and score >= 90:

            factor = 1.50

        elif probability >= 90:

            factor = 1.25

        elif probability >= 80:

            factor = 1.00

        else:

            factor = 0.50

        state.recovery_plan.recover_next_trade = round(

            state.recovery_plan.recover_next_trade
            * factor,

            2,

        )

        return state
