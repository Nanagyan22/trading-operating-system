from dataclasses import dataclass


@dataclass(slots=True)
class TimelineEvent:

    timestamp: str

    event: str

    details: str

    level: int = 0

    pair: str = ""

    direction: str = ""

    stake: float = 0.0

    completed: bool = False

    result: str | None = None
