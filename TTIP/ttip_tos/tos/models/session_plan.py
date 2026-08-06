from dataclasses import dataclass


@dataclass(slots=True)
class SessionPlan:

    expected_trades: int

    planned_losses: int

    maximum_losses: int

    historical_win_rate: float

    reserve_required: float

    recovery_budget: float

    target_profit: float

    worst_case_exposure: float
