from dataclasses import dataclass


@dataclass(slots=True)
class TradeCommand:

    account_id: int

    pair: str

    direction: str

    duration_seconds: int

    entry_time: str

    martingale_1: str | None = None

    martingale_2: str | None = None

    martingale_3: str | None = None

    stake: float = 0.0

    multiplier: float = 1.0

    max_martingale: int = 0

    strategy: str = ""
