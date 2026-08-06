from dataclasses import dataclass


@dataclass(slots=True)
class SimulatedBrokerResult:

    result: str

    martingale_level: int

    profit_loss: float
