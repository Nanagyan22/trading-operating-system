from dataclasses import dataclass


@dataclass(slots=True)
class AttackPlan:

    mode: str

    attack_factor: float

    reason: str
