from dataclasses import dataclass


@dataclass(slots=True)
class FinalDecision:

    approved: bool

    score: float

    reason: str
