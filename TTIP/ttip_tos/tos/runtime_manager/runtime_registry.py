from __future__ import annotations

from threading import RLock

from .account_runtime import AccountRuntime


class RuntimeRegistry:

    def __init__(self):

        self._runtimes: dict[int, AccountRuntime] = {}

        self._lock = RLock()

    def add(
        self,
        runtime: AccountRuntime,
    ) -> None:

        with self._lock:

            self._runtimes[runtime.account_id] = runtime

    def get(
        self,
        account_id: int,
    ) -> AccountRuntime | None:

        with self._lock:

            return self._runtimes.get(account_id)

    def exists(
        self,
        account_id: int,
    ) -> bool:

        with self._lock:

            return account_id in self._runtimes

    def remove(
        self,
        account_id: int,
    ) -> AccountRuntime | None:

        with self._lock:

            return self._runtimes.pop(account_id, None)

    def all(self) -> list[AccountRuntime]:

        with self._lock:

            return list(self._runtimes.values())

    def count(self) -> int:

        with self._lock:

            return len(self._runtimes)
