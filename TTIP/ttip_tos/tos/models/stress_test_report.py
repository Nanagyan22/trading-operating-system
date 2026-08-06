from dataclasses import dataclass


@dataclass(slots=True, frozen=True)
class StressTestReport:

    simulations: int

    profitable_sessions: int

    losing_sessions: int

    average_ending_balance: float

    average_profit: float

    best_balance: float

    worst_balance: float

    probability_of_profit: float

    survival_rate: float
