class AdaptivePositionEngine:

    def run(self, state):

        risk = state.allocation.final_risk_percent

        budget = state.session_budget.remaining_budget

        debt = state.account.recovery_debt

        balance = state.account.balance

        if budget < balance * 0.50:

            risk *= 0.80

        if debt > balance * 0.10:

            risk *= 0.75

        if state.carry_forward.active:

            risk *= 0.80

        state.allocation.final_risk_percent = round(
            max(0.50, risk),
            2,
        )

        return state
