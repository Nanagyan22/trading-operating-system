from dataclasses import dataclass


@dataclass(slots=True)
class SimulationLedger:

    starting_balance: float

    current_balance: float

    total_profit: float

    total_loss: float

    recovery_debt: float

    trades: int

    wins: int

    losses: int
