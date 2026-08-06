from dataclasses import dataclass


@dataclass(slots=True)
class AccountState:

    balance: float

    reserved_capital: float

    recovery_debt: float

    session_profit: float

    daily_profit: float
