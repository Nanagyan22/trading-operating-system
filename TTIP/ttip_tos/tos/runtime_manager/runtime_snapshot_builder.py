from __future__ import annotations

from .runtime_log_service import RuntimeLogService
from .runtime_snapshot import RuntimeSnapshot


class RuntimeSnapshotBuilder:

    def build(self, runtime):

        logger = RuntimeLogService.instance()

        latest = logger.latest(1)

        last_event = latest[0].message if latest else None

        last_signal = None
        last_decision = None

        if runtime.state is not None:

            if runtime.state.signal is not None:
                last_signal = runtime.state.signal.pair

            if runtime.state.final_decision is not None:
                last_decision = runtime.state.final_decision.reason

        return RuntimeSnapshot(

            account_id=runtime.account_id,

            runtime_mode=runtime.controller.status().mode.name,

            worker_alive=(
                runtime.worker is not None
                and runtime.worker._thread is not None
                and runtime.worker._thread.is_alive()
            ),

            queue_size=runtime.queue.size(),

            balance=runtime.account.balance,

            recovery_debt=runtime.account.recovery_debt,

            last_activity=runtime.last_activity,

            last_event=last_event,

            last_decision=last_decision,

            last_signal=last_signal,
        )
