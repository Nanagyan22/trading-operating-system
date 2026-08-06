from tos.models.attack_plan import AttackPlan


class AttackEngine:

    def run(self, state):

        score = state.decision_snapshot.decision_score

        debt = state.account.recovery_debt

        if debt > 0:

            mode = "RECOVERY"
            factor = 0.80
            reason = "Recovery debt active."

        elif score >= 95:

            mode = "ATTACK"
            factor = 1.30
            reason = "Exceptional opportunity."

        elif score >= 90:

            mode = "NORMAL"
            factor = 1.00
            reason = "Strong opportunity."

        elif score >= 80:

            mode = "CAUTIOUS"
            factor = 0.75
            reason = "Moderate opportunity."

        else:

            mode = "DEFENSIVE"
            factor = 0.50
            reason = "Capital protection."

        state.attack = AttackPlan(

            mode=mode,

            attack_factor=factor,

            reason=reason,

        )

        return state
