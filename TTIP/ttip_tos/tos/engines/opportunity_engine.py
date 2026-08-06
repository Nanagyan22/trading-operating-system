from tos.models.opportunity_plan import (
    OpportunityPlan,
)


class OpportunityEngine:

    def run(self, state):

        score = (
            state.decision_snapshot.decision_score
        )

        if score >= 95:

            level = "EXCEPTIONAL"

            attack = True

        elif score >= 90:

            level = "HIGH"

            attack = False

        elif score >= 80:

            level = "GOOD"

            attack = False

        elif score >= 70:

            level = "MODERATE"

            attack = False

        else:

            level = "LOW"

            attack = False

        state.opportunity = OpportunityPlan(

            score=score,

            level=level,

            attack=attack,

            explanation=(
                "Opportunity derived from "
                "Decision Intelligence."
            ),

        )

        return state
