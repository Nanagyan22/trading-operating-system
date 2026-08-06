from __future__ import annotations

from tos.models.runtime_status import RuntimeMode

from .production_readiness import ProductionReadiness


class ProductionReadinessChecker:

    def check(self, runtime):

        worker_alive = (
            runtime.worker is not None
            and runtime.worker._thread is not None
            and runtime.worker._thread.is_alive()
        )

        return ProductionReadiness(

            telegram_ok=True,

            analytics_ok=True,

            runtime_ok=runtime.active,

            broker_ok=True,

            account_ok=True,

            runtime_mode_ok=(
                runtime.controller.status().mode
                == RuntimeMode.RUNNING
            ),

            queue_ok=runtime.queue.size() < 100,

            worker_ok=worker_alive,
        )
