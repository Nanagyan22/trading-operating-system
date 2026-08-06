from __future__ import annotations

from .runtime_logger import RuntimeLogger


class RuntimeLogService:

    _instance = None

    @classmethod
    def instance(cls) -> RuntimeLogger:

        if cls._instance is None:

            cls._instance = RuntimeLogger()

        return cls._instance
