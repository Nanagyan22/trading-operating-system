from __future__ import annotations

import json
from dataclasses import asdict
from datetime import datetime
from pathlib import Path

from .runtime_log_service import RuntimeLogService


class RuntimeLogStore:

    def __init__(
        self,
        path: str = "runtime_events.json",
    ):

        self._path = Path(path)

    def save(self):

        logger = RuntimeLogService.instance()

        payload = []

        for event in logger.latest(1000):

            item = asdict(event)

            for key, value in item.items():

                if isinstance(value, datetime):

                    item[key] = value.isoformat()

            payload.append(item)

        self._path.write_text(
            json.dumps(
                payload,
                indent=2,
            )
        )

        return len(payload)

    def load(self):

        if not self._path.exists():
            return []

        return json.loads(
            self._path.read_text()
        )
