from dataclasses import dataclass


@dataclass(slots=True)
class RecoveryAllocation:

    debt: float

    recovery_this_trade: float

    debt_after_trade: float

    allocation_percent: float

    aggressive: bool
