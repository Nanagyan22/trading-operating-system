from dataclasses import dataclass


@dataclass(slots=True)
class TradeEligibility:

    eligible: bool

    available_balance: float

    required_capital: float

    remaining_balance: float

    reserve_protected: bool

    reason: str
