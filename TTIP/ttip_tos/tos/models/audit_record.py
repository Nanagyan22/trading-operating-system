from dataclasses import dataclass


@dataclass(slots=True)
class AuditRecord:

    timestamp: str

    pair: str

    direction: str

    probability: float

    decision_score: float

    strategy: str

    risk_level: str

    stake: float

    approved: bool

    reason: str
