from dataclasses import dataclass


@dataclass(slots=True)
class SimulationResult:

    trades: int

    wins: int

    losses: int

    ending_balance: float

    recovery_debt: float

    profitable: bool
