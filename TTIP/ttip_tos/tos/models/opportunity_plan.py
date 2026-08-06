from dataclasses import dataclass


@dataclass(slots=True)
class OpportunityPlan:

    score: float

    level: str

    attack: bool

    explanation: str
