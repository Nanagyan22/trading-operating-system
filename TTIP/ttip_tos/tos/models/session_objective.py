from dataclasses import dataclass


@dataclass(slots=True)
class SessionObjective:

    target_profit: float

    maximum_drawdown: float

    planned_losses: int

    recovery_target: float

    completion_target: float

    mission: str
