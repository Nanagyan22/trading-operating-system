from __future__ import annotations

from .runtime_worker import RuntimeWorker


class RuntimeRecovery:

    def recover(self, runtime):

        if runtime.worker is None:

            worker = RuntimeWorker(runtime)

            worker.start()

            runtime.worker = worker

            return True

        thread = runtime.worker._thread

        if thread is None or not thread.is_alive():

            worker = RuntimeWorker(runtime)

            worker.start()

            runtime.worker = worker

            return True

        return False
