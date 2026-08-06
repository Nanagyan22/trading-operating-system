from dataclasses import dataclass


@dataclass(slots=True)
class WorstCaseCapital:

    required_capital: float

    available_capital: float

    reserve_remaining: float

    survival_ratio: float

    survivable: bool

    reason: str
