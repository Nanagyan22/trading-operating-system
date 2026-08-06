from dataclasses import dataclass


@dataclass(slots=True)
class BrokerResult:

    trade_id: int

    status: str

    profit_loss: float

    balance_after_trade: float

    payout_percent: float

    martingale_level: int

    broker_reference: str | None = None
