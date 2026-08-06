from dataclasses import dataclass


@dataclass(slots=True)
class RuntimeSignal:

    pair: str

    direction: str

    duration_seconds: int

    entry_time: str

    martingale_1: str | None = None

    martingale_2: str | None = None

    martingale_3: str | None = None

    session: str = "DEFAULT"

    live: bool = True
