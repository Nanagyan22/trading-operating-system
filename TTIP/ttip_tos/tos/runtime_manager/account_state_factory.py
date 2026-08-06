from tos.models.account_state import AccountState


class AccountStateFactory:

    def build(
        self,
        *,
        balance: float = 0.0,
        reserved_capital: float = 0.0,
        recovery_debt: float = 0.0,
        session_profit: float = 0.0,
        daily_profit: float = 0.0,
    ) -> AccountState:

        return AccountState(

            balance=balance,

            reserved_capital=reserved_capital,

            recovery_debt=recovery_debt,

            session_profit=session_profit,

            daily_profit=daily_profit,

        )
