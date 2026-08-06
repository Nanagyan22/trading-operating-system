from dataclasses import dataclass


@dataclass(slots=True)
class ExecutionStrategy:

    mode: str

    attack_factor: float

    allocation_factor: float

    final_risk_percent: float

    explanation: str
