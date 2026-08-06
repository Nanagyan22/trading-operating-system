from __future__ import annotations

from .runtime_event import RuntimeEvent, RuntimeEventType
from .runtime_manager import RuntimeManager
from .runtime_request import RuntimeRequest
from .runtime_snapshot_builder import RuntimeSnapshotBuilder
from .runtime_snapshot_serializer import RuntimeSnapshotSerializer


class RuntimeEventDispatcher:

    def __init__(
        self,
        manager: RuntimeManager,
    ):
        self._manager = manager
        self._snapshot_builder = RuntimeSnapshotBuilder()
        self._serializer = RuntimeSnapshotSerializer()

    def dispatch(
        self,
        event: RuntimeEvent,
    ):

        # ==========================================
        # 1. TRADING SIGNAL
        # ==========================================
        if event.event_type == RuntimeEventType.SIGNAL:
            request = RuntimeRequest(
                account_id=event.account_id,
                signal=event.signal,
                received_at=event.timestamp,
                source=event.source,
            )
            self._manager.submit_request(request)
            return

        # ==========================================
        # 2. FRONTEND COMMANDS (LOGIN, SYNC, SWITCH)
        # ==========================================
        if event.event_type in [
            RuntimeEventType.LOGIN_REQUEST,
            RuntimeEventType.SYNC_REQUEST,
            RuntimeEventType.MODE_SWITCH_REQUEST
        ]:
            # FIX: Just pass the event directly to the worker queue!
            # The worker natively understands 'event.event_type' and 'event.payload'
            self._manager.submit_request(event)
            return

        # ==========================================
        # 3. PAUSE RUNTIME
        # ==========================================
        if event.event_type == RuntimeEventType.PAUSE:
            self._manager.pause(
                event.account_id,
                changed_by=event.source,
            )
            return

        # ==========================================
        # 4. RESUME RUNTIME
        # ==========================================
        if event.event_type == RuntimeEventType.RESUME:
            self._manager.resume(
                event.account_id,
                changed_by=event.source,
            )
            return

        # ==========================================
        # 5. RUNTIME STATUS REQUEST
        # ==========================================
        if event.event_type == RuntimeEventType.STATUS:
            runtime = self._manager.get_or_create(
                event.account_id,
            )
            snapshot = self._snapshot_builder.build(
                runtime,
            )
            return self._serializer.serialize(
                snapshot,
            )

        # ==========================================
        # 6. EMERGENCY STOP
        # ==========================================
        if event.event_type == RuntimeEventType.EMERGENCY_STOP:
            self._manager.emergency_stop(
                event.account_id,
                changed_by=event.source,
            )
            return

        # ==========================================
        # 7. UNKNOWN / FUTURE RUNTIME EVENTS
        # ==========================================
        runtime = self._manager.get_or_create(
            event.account_id,
        )
        runtime.touch()
