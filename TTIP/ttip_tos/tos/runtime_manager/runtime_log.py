from __future__ import annotations

from dataclasses import dataclass, field
from datetime import datetime


@dataclass(slots=True)
class RuntimeLog:

    timestamp: datetime = field(default_factory=datetime.utcnow)

    account_id: int = 0

    level: str = "INFO"

    component: str = ""

    message: str = ""

    details: dict | None = None
