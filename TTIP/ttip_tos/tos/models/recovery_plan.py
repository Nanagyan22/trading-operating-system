from dataclasses import dataclass


@dataclass(slots=True)
class RecoveryPlan:

    debt: float

    recover_next_trade: float

    remaining_budget: float

    trades_remaining: int

    aggressive: bool
