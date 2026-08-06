from __future__ import annotations

from dataclasses import dataclass, field


@dataclass(slots=True)
class ProductionReadiness:

    telegram_ok: bool = False

    analytics_ok: bool = False

    runtime_ok: bool = False

    broker_ok: bool = False

    account_ok: bool = False

    runtime_mode_ok: bool = False

    queue_ok: bool = False

    worker_ok: bool = False

    ready: bool = field(init=False)

    def __post_init__(self):

        self.ready = all([
            self.telegram_ok,
            self.analytics_ok,
            self.runtime_ok,
            self.broker_ok,
            self.account_ok,
            self.runtime_mode_ok,
            self.queue_ok,
            self.worker_ok,
        ])
