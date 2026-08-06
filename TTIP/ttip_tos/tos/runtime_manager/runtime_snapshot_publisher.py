from __future__ import annotations

import json

from .runtime_snapshot_registry import RuntimeSnapshotRegistry


class RuntimeSnapshotPublisher:

    CHANNEL = "ttip.runtime.snapshot"

    def __init__(self):

        self._registry = RuntimeSnapshotRegistry()

    async def publish(
        self,
        redis_client,
        runtime_registry,
    ):

        payload = self._registry.all(
            runtime_registry,
        )

        await redis_client.publish(
            self.CHANNEL,
            json.dumps(payload),
        )

        return len(payload)
