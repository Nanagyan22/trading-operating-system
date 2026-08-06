from __future__ import annotations

from .runtime_snapshot_builder import RuntimeSnapshotBuilder
from .runtime_snapshot_serializer import RuntimeSnapshotSerializer


class RuntimeSnapshotRegistry:

    def __init__(self):

        self._builder = RuntimeSnapshotBuilder()

        self._serializer = RuntimeSnapshotSerializer()

    def all(self, registry):

        snapshots = []

        for runtime in registry.all():

            snapshot = self._builder.build(runtime)

            snapshots.append(
                self._serializer.serialize(snapshot)
            )

        return snapshots
