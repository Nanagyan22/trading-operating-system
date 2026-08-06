from dataclasses import dataclass


@dataclass(slots=True)
class SessionSettlement:

    completed: bool

    target_profit: float

    actual_profit: float

    remaining_debt: float

    carry_forward: bool

    successful: bool

    summary: str
