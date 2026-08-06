from __future__ import annotations

from .runtime_recovery import RuntimeRecovery


class RuntimeWatchdog:

    def __init__(self):

        self._recovery = RuntimeRecovery()

    def inspect(self, registry):

        recovered = 0

        for runtime in registry.all():

            if runtime.worker is None:
                continue

            thread = runtime.worker._thread

            if thread is None or not thread.is_alive():

                if self._recovery.recover(runtime):

                    recovered += 1

        return recovered
