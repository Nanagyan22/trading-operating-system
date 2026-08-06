from __future__ import annotations

from .runtime_log_store import RuntimeLogStore
from .runtime_snapshot_store import RuntimeSnapshotStore


class RuntimePersistenceService:

    def __init__(self):

        self._snapshots = RuntimeSnapshotStore()

        self._logs = RuntimeLogStore()

    def persist(
        self,
        registry,
    ):

        snapshot_count = self._snapshots.save(
            registry,
        )

        log_count = self._logs.save()

        return {

            "snapshots": snapshot_count,

            "logs": log_count,

        }
