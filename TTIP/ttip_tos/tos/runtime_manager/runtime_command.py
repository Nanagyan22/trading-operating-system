from dataclasses import dataclass


@dataclass(slots=True)
class RuntimeCommand:

    account_id: int

    user_id: int

    pair: str

    direction: str

    duration_seconds: int

    entry_time: str

    martingale_1: str | None = None

    martingale_2: str | None = None

    martingale_3: str | None = None

    session: str = "DEFAULT"

    live: bool = True

    source: str = "Redis"

    runtime_mode: str = "RUNNING"

    broker: str = "PocketOption"

    issued_at: str | None = None
