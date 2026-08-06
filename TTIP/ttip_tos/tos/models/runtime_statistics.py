from dataclasses import dataclass


@dataclass(slots=True)
class RuntimeStatistics:

    sessions: int

    profitable_sessions: int

    losing_sessions: int

    average_balance: float

    average_profit: float

    best_balance: float

    worst_balance: float

    profit_probability: float
