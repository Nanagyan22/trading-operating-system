from tos.runtime.trading_state import TradingState


class ReserveEngine:

    def run(self, state: TradingState):

        reserve = max(

            state.account.balance * 0.25,

            state.account.reserved_capital,

        )

        state.reserved_balance = round(
            reserve,
            2,
        )

        state.available_balance = round(

            state.account.balance
            - reserve,

            2,

        )

        return state
