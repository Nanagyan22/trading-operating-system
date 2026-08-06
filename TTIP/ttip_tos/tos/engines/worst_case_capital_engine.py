from tos.models.worst_case_capital import (
    WorstCaseCapital,
)


class WorstCaseCapitalEngine:

    def run(self, state):

        exposure = state.martingale.total_exposure

        recovery = state.recovery_plan.recover_next_trade

        reserve = state.capital.protected_balance

        available = state.account.balance

        required = round(
            exposure + recovery + reserve,
            2,
        )

        remaining = round(
            available - required,
            2,
        )

        ratio = 0.0

        if required > 0:

            ratio = round(
                available / required * 100,
                2,
            )

        survivable = available >= required

        reason = (

            "Worst-case capital verified."

            if survivable

            else

            "Reduce exposure before trading."

        )

        state.worst_case = WorstCaseCapital(

            required_capital=required,

            available_capital=round(
                available,
                2,
            ),

            reserve_remaining=max(
                0.0,
                remaining,
            ),

            survival_ratio=ratio,

            survivable=survivable,

            reason=reason,

        )

        return state
