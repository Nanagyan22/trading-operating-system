from dataclasses import dataclass


@dataclass(slots=True)
class SimulationSession:

    expected_trades: int

    completed_trades: int

    wins: int

    losses: int

    active: bool
