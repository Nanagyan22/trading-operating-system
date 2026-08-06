from __future__ import annotations

from .runtime_log_service import RuntimeLogService


class RuntimeEventViewer:

    def latest(
        self,
        limit: int = 20,
    ):

        logger = RuntimeLogService.instance()

        return logger.latest(limit)
