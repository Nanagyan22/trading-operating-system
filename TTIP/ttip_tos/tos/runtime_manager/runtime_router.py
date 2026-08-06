from __future__ import annotations

from datetime import datetime

from tos.models.runtime_signal import RuntimeSignal

from .runtime_manager import RuntimeManager
from .runtime_request import RuntimeRequest


class RuntimeRouter:

    def __init__(
        self,
        manager: RuntimeManager,
    ):

        self._manager = manager

    def route(
        self,
        payload: dict,
    ):

        signal = RuntimeSignal(

            pair=payload["pair"],

            direction=payload["direction"],

            duration_seconds=payload["duration_seconds"],

            entry_time=payload["entry_time"],

            martingale_1=payload.get("martingale_1"),

            martingale_2=payload.get("martingale_2"),

            martingale_3=payload.get("martingale_3"),

            session=payload["session"],

            live=payload.get(
                "live",
                True,
            ),

        )

        request = RuntimeRequest(

            account_id=payload["account_id"],

            signal=signal,

            received_at=datetime.utcnow(),

            source=payload.get(
                "source",
                "Redis",
            ),

        )

        self._manager.submit_request(
            request,
        )

        return request
