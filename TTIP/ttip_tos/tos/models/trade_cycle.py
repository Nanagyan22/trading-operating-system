from dataclasses import dataclass


@dataclass(slots=True)
class TradeCycle:

    trade_number: int

    pair: str

    direction: str

    result: str

    profit_loss: float

    balance: float
