from dataclasses import dataclass


@dataclass(slots=True)
class TradeAllocation:

    allocation_factor: float

    recovery_factor: float

    final_risk_percent: float

    explanation: str
