from dataclasses import dataclass


@dataclass(slots=True)
class CapitalProtection:

    protected_balance: float

    tradable_balance: float

    reserve_ratio: float

    safe_to_trade: bool

    reason: str
