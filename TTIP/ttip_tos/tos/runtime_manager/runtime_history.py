from __future__ import annotations

from collections import deque


class RuntimeHistory:

    def __init__(
        self,
        max_entries: int = 100,
    ):

        self._history = deque(maxlen=max_entries)

    def add(
        self,
        snapshot,
    ):

        self._history.append(snapshot)

    def latest(
        self,
        limit: int = 20,
    ):

        return list(self._history)[-limit:]

    def count(self):

        return len(self._history)
