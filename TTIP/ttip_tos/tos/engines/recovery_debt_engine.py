from tos.models.recovery_state import RecoveryState


class RecoveryDebtEngine:

    def run(self, state):

        debt = state.account.recovery_debt

        active = debt > 0

        state.recovery = RecoveryState(

            debt=round(debt, 2),

            planned_recovery=round(
                debt * 0.25,
                2,
            ),

            recovered=0.0,

            remaining=round(
                debt,
                2,
            ),

            active=active,

        )

        return state
