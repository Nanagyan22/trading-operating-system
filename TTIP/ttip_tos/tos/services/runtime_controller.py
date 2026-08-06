from datetime import datetime

from tos.models.runtime_status import RuntimeMode, RuntimeStatus


class RuntimeController:

    def __init__(self):

        self._status = RuntimeStatus()

    def status(self):

        return self._status

    def running(self):

        return self._status.mode == RuntimeMode.RUNNING

    def pause(
        self,
        changed_by="Dashboard",
        reason="Pause requested",
    ):

        self._status.mode = RuntimeMode.PAUSED
        self._status.changed_at = datetime.utcnow()
        self._status.changed_by = changed_by
        self._status.reason = reason

    def resume(
        self,
        changed_by="Dashboard",
    ):

        self._status.mode = RuntimeMode.RUNNING
        self._status.changed_at = datetime.utcnow()
        self._status.changed_by = changed_by
        self._status.reason = "Resumed"

    def emergency_stop(
        self,
        changed_by="Dashboard",
    ):

        self._status.mode = RuntimeMode.EMERGENCY_STOP
        self._status.changed_at = datetime.utcnow()
        self._status.changed_by = changed_by
        self._status.reason = "Emergency Stop"
