from __future__ import annotations

from dataclasses import dataclass, field
from datetime import datetime

from tos.broker.pocket_option.executor import PocketOptionExecutor
from tos.runtime.trading_state import TradingState
from tos.services.runtime_controller import RuntimeController

from .runtime_queue import RuntimeQueue
from tos.models.account_state import AccountState


@dataclass(slots=True)
class AccountRuntime:

    account_id: int

    controller: RuntimeController

    executor: PocketOptionExecutor

    account: AccountState = field(
        default_factory=lambda: AccountState(
            balance=0.0,
            reserved_capital=0.0,
            recovery_debt=0.0,
            session_profit=0.0,
            daily_profit=0.0,
        )
    )

    queue: RuntimeQueue = field(default_factory=RuntimeQueue)

    state: TradingState | None = None

    created_at: datetime = field(default_factory=datetime.utcnow)

    last_activity: datetime = field(default_factory=datetime.utcnow)

    worker: object | None = None

    active: bool = True

    def touch(self):

        self.last_activity = datetime.utcnow()
