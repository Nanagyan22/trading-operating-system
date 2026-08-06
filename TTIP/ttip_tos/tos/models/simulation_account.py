from dataclasses import dataclass


@dataclass(slots=True)
class SimulationAccount:

    balance: float

    peak_balance: float

    recovery_debt: float

    session_profit: float

    total_profit: float

    total_drawdown: float
