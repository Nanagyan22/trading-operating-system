from __future__ import annotations

import json
from pathlib import Path

from .runtime_snapshot_registry import RuntimeSnapshotRegistry


class RuntimeSnapshotStore:

    def __init__(
        self,
        path: str = "runtime_snapshots.json",
    ):

        self._path = Path(path)

        self._registry = RuntimeSnapshotRegistry()

    def save(
        self,
        runtime_registry,
    ):

        snapshots = self._registry.all(
            runtime_registry,
        )

        self._path.write_text(
            json.dumps(
                snapshots,
                indent=2,
            )
        )

        return len(snapshots)

    def load(self):

        if not self._path.exists():
            return []

        return json.loads(
            self._path.read_text()
        )
