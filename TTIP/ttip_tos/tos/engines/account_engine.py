from tos.runtime.trading_state import TradingState


class AccountEngine:

    def run(self, state: TradingState):

        state.available_balance = round(

            state.account.balance
            - state.account.reserved_capital,

            2,

        )

        return state
