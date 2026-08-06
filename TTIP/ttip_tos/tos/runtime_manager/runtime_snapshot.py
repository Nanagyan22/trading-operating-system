from __future__ import annotations

from dataclasses import dataclass
from datetime import datetime


@dataclass(slots=True)
class RuntimeSnapshot:

    account_id: int

    runtime_mode: str

    worker_alive: bool

    queue_size: int

    balance: float

    recovery_debt: float

    last_activity: datetime

    last_event: str | None

    last_decision: str | None

    last_signal: str | None
