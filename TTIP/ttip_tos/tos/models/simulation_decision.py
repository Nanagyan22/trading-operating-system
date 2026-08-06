from dataclasses import dataclass


@dataclass(slots=True)
class SimulationDecision:

    trade: bool

    reason: str
