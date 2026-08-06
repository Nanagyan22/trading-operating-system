from dataclasses import dataclass


@dataclass(slots=True)
class PositionPlan:

    risk_percent: float

    m0: float

    m1: float

    m2: float

    m3: float

    total_exposure: float
