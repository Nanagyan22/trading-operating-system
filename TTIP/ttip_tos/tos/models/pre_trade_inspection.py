from dataclasses import dataclass


@dataclass(slots=True)
class PreTradeInspection:

    broker_balance: float

    payout_percent: float

    asset_available: bool

    market_open: bool

    seconds_to_entry: int

    approved: bool

    reason: str
