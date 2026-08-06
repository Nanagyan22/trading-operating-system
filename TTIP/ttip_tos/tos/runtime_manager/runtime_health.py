from __future__ import annotations

from dataclasses import dataclass, field
from datetime import datetime


@dataclass(slots=True)
class RuntimeHealth:

    account_id: int

    running: bool = True

    queue_size: int = 0

    last_activity: datetime = field(default_factory=datetime.utcnow)

    worker_alive: bool = False

    controller_mode: str = "UNKNOWN"

    broker_connected: bool = False

    last_error: str | None = None
