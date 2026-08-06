from __future__ import annotations

from dataclasses import dataclass
from datetime import datetime


@dataclass(slots=True)
class RuntimeHeartbeat:

    account_id: int

    timestamp: datetime

    worker_alive: bool

    queue_size: int

    runtime_mode: str
