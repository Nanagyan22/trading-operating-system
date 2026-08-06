from dataclasses import dataclass


@dataclass(slots=True)
class SessionBudget:

    total_budget: float

    reserve_budget: float

    recovery_budget: float

    attack_budget: float

    remaining_budget: float
