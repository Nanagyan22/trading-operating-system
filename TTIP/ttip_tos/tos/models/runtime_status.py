from dataclasses import dataclass
from enum import Enum
from datetime import datetime


class RuntimeMode(str, Enum):
    RUNNING = "RUNNING"
    PAUSED = "PAUSED"
    EMERGENCY_STOP = "EMERGENCY_STOP"


@dataclass(slots=True)
class RuntimeStatus:

    mode: RuntimeMode = RuntimeMode.RUNNING

    changed_at: datetime = datetime.utcnow()

    changed_by: str = "SYSTEM"

    reason: str = "Startup"
