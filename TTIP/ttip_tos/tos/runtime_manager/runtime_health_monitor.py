from __future__ import annotations

from .runtime_health import RuntimeHealth


class RuntimeHealthMonitor:

    def inspect(self, runtime):

        return RuntimeHealth(

            account_id=runtime.account_id,

            running=runtime.active,

            queue_size=runtime.queue.size(),

            last_activity=runtime.last_activity,

            worker_alive=(
                runtime.worker is not None
                and runtime.worker._thread is not None
                and runtime.worker._thread.is_alive()
            ),

            controller_mode=runtime.controller.status().mode.name,

            broker_connected=False,
        )
