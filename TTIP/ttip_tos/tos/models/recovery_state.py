from dataclasses import dataclass


@dataclass(slots=True)
class RecoveryState:

    debt: float

    planned_recovery: float

    recovered: float

    remaining: float

    active: bool
