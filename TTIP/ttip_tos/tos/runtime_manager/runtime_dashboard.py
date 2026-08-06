from __future__ import annotations

from dataclasses import dataclass


@dataclass(slots=True)
class RuntimeDashboard:

    runtime_count: int

    active_workers: int

    queued_requests: int

    healthy_runtimes: int

    paused_runtimes: int

    emergency_stopped: int
