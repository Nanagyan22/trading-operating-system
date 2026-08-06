from __future__ import annotations

from tos.models.runtime_status import RuntimeMode

from .runtime_dashboard import RuntimeDashboard


class RuntimeDashboardService:

    def build(self, registry):

        runtimes = registry.all()

        workers = 0
        queued = 0
        healthy = 0
        paused = 0
        stopped = 0

        for runtime in runtimes:

            queued += runtime.queue.size()

            if (
                runtime.worker
                and runtime.worker._thread
                and runtime.worker._thread.is_alive()
            ):
                workers += 1

            mode = runtime.controller.status().mode

            if mode == RuntimeMode.RUNNING:
                healthy += 1
            elif mode == RuntimeMode.PAUSED:
                paused += 1
            elif mode == RuntimeMode.EMERGENCY_STOP:
                stopped += 1

        return RuntimeDashboard(

            runtime_count=len(runtimes),

            active_workers=workers,

            queued_requests=queued,

            healthy_runtimes=healthy,

            paused_runtimes=paused,

            emergency_stopped=stopped,

        )
