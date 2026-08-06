from dataclasses import dataclass


@dataclass(slots=True)
class SimulatedSignal:

    pair: str

    direction: str

    session: str

    hour: int

    trade_position: int

    live: bool
