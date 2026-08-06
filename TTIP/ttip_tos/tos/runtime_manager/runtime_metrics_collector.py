from __future__ import annotations

from .runtime_metrics import RuntimeMetrics


class RuntimeMetricsCollector:

    def collect(self, registry):

        runtimes = registry.all()

        workers = 0
        queued = 0

        for runtime in runtimes:

            queued += runtime.queue.size()

            if (
                runtime.worker
                and runtime.worker._thread
                and runtime.worker._thread.is_alive()
            ):
                workers += 1

        return RuntimeMetrics(

            runtime_count=len(runtimes),

            active_workers=workers,

            queued_requests=queued,
        )
