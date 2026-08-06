from __future__ import annotations

from datetime import datetime

from .runtime_heartbeat import RuntimeHeartbeat


class RuntimeHeartbeatPublisher:

    def publish(self, runtime):

        return RuntimeHeartbeat(

            account_id=runtime.account_id,

            timestamp=datetime.utcnow(),

            worker_alive=(
                runtime.worker is not None
                and runtime.worker._thread is not None
                and runtime.worker._thread.is_alive()
            ),

            queue_size=runtime.queue.size(),

            runtime_mode=runtime.controller.status().mode.name,
        )
