from dataclasses import dataclass


@dataclass(slots=True)
class CarryForwardPlan:

    current_debt: float

    carry_forward: float

    next_session_target: float

    estimated_sessions: int

    active: bool
