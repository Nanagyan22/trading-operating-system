from dataclasses import dataclass


@dataclass(slots=True)
class SessionForecast:

    expected_trades: int

    expected_wins: float

    expected_losses: float

    expected_profit: float

    expected_drawdown: float

    confidence: float
