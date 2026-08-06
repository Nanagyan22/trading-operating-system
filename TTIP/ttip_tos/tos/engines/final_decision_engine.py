from tos.models.final_decision import FinalDecision


class FinalDecisionEngine:

    def run(self, state):

        score = state.decision_snapshot.decision_score

        minimum_score = (
            state.decision_snapshot
            .policy
            .minimum_decision_score
        )

        approved = True

        reason = "APPROVED"

        if score < minimum_score:

            approved = False

            reason = (
                f"Decision score below policy threshold "
                f"({minimum_score})."
            )

        elif not state.capital.safe_to_trade:

            approved = False

            reason = "Capital protection active."

        elif not state.inspection.approved:

            approved = False

            reason = state.inspection.reason

        elif not state.worst_case.survivable:

            approved = False

            reason = "Worst-case capital failed."

        elif not state.eligibility.eligible:

            approved = False

            reason = state.eligibility.reason

        state.final_decision = FinalDecision(

            approved=approved,

            score=score,

            reason=reason,

        )

        return state
