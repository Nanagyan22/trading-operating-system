from __future__ import annotations

from dataclasses import dataclass
from datetime import datetime

from tos.models.runtime_signal import RuntimeSignal


@dataclass(slots=True)
class RuntimeRequest:

    account_id: int

    signal: RuntimeSignal

    received_at: datetime

    source: str
