from __future__ import annotations

from dataclasses import asdict
from datetime import datetime


class RuntimeSnapshotSerializer:

    def serialize(self, snapshot):

        data = asdict(snapshot)

        for key, value in data.items():

            if isinstance(value, datetime):

                data[key] = value.isoformat()

        return data
