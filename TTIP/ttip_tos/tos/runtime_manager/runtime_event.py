from __future__ import annotations

from dataclasses import dataclass
from datetime import datetime
from enum import Enum

from tos.models.runtime_signal import RuntimeSignal


class RuntimeEventType(str, Enum):

    SIGNAL = "SIGNAL"

    SESSION_START = "SESSION_START"

    SESSION_END = "SESSION_END"

    LIVE_SESSION_START = "LIVE_SESSION_START"

    LIVE_SESSION_END = "LIVE_SESSION_END"

    HEARTBEAT = "HEARTBEAT"

    ACCOUNT_SYNC = "ACCOUNT_SYNC"

    PAUSE = "PAUSE"

    RESUME = "RESUME"

    STATUS = "STATUS"

    EMERGENCY_STOP = "EMERGENCY_STOP"

    ADMIN_LOCK = "ADMIN_LOCK"

    ADMIN_UNLOCK = "ADMIN_UNLOCK"

    # 🔥 ADDED FRONTEND COMMANDS 🔥
    LOGIN_REQUEST = "LOGIN_REQUEST"
    MODE_SWITCH_REQUEST = "MODE_SWITCH_REQUEST"
    SYNC_REQUEST = "SYNC_REQUEST"


@dataclass(slots=True)
class RuntimeEvent:

    account_id: int

    event_type: RuntimeEventType

    timestamp: datetime

    signal: RuntimeSignal | None = None

    payload: dict | None = None

    source: str = "ETL"
