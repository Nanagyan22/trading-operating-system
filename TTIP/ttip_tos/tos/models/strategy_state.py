from dataclasses import dataclass


@dataclass(slots=True)
class StrategyState:

    mode: str

    risk_level: str

    position_factor: float

    multiplier: float

    max_martingale: int
