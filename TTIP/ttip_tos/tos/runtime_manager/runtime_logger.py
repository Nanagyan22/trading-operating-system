from __future__ import annotations

from collections import deque

from .runtime_log import RuntimeLog


class RuntimeLogger:

    MAX_EVENTS = 1000

    def __init__(self):

        self._events = deque(maxlen=self.MAX_EVENTS)

    def write(
        self,
        *,
        account_id: int,
        component: str,
        message: str,
        level: str = "INFO",
        details: dict | None = None,
    ):

        self._events.append(

            RuntimeLog(

                account_id=account_id,

                component=component,

                message=message,

                level=level,

                details=details,

            )

        )

    def latest(
        self,
        limit: int = 20,
    ):

        return list(self._events)[-limit:]

    def count(self):

        return len(self._events)
