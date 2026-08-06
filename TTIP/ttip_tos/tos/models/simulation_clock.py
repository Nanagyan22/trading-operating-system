from dataclasses import dataclass
from datetime import datetime


@dataclass(slots=True)
class SimulationClock:

    current_time: datetime

    trade_number: int = 0

    session_number: int = 1

    finished: bool = False
