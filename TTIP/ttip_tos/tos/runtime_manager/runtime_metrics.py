from __future__ import annotations

from dataclasses import dataclass


@dataclass(slots=True)
class RuntimeMetrics:

    runtime_count: int

    active_workers: int

    queued_requests: int
