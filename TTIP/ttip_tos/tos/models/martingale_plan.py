from dataclasses import dataclass


@dataclass(slots=True)
class MartingalePlan:

    enabled: bool

    multiplier: float

    maximum_level: int

    m0: float

    m1: float

    m2: float

    m3: float

    total_exposure: float

    reason: str
