from __future__ import annotations

from datetime import datetime

from tos.models.runtime_signal import RuntimeSignal

from .runtime_event import RuntimeEvent, RuntimeEventType


class RuntimeEventMapper:

    def map(
        self,
        payload: dict,
    ) -> RuntimeEvent:

        event_type_str = payload.get(
            "event_type",
            "SIGNAL",
        )

        try:

            event_type = RuntimeEventType(
                event_type_str,
            )

        except ValueError:

            raise ValueError(
                f"'{event_type_str}' is not a valid RuntimeEventType. Did you update the Enum?"
            )

        signal = None

        if event_type == RuntimeEventType.SIGNAL:

            is_live = payload.get("live")

            if is_live is None:

                is_live = (
                    payload.get(
                        "runtime_mode",
                        "LIVE",
                    ).upper()
                    == "LIVE"
                )

            signal = RuntimeSignal(

                pair=payload.get(
                    "pair",
                    "UNKNOWN",
                ),

                direction=payload.get(
                    "direction",
                    "UNKNOWN",
                ),

                duration_seconds=payload.get(
                    "duration_seconds",
                    60,
                ),

                entry_time=payload.get(
                    "entry_time",
                    "NOW",
                ),

                martingale_1=payload.get(
                    "martingale_1",
                ),

                martingale_2=payload.get(
                    "martingale_2",
                ),

                martingale_3=payload.get(
                    "martingale_3",
                ),

                session=payload.get(
                    "session",
                    "DEFAULT",
                ),

                live=is_live,

            )

        return RuntimeEvent(

            account_id=payload.get(
                "account_id",
                1,
            ),

            event_type=event_type,

            timestamp=datetime.utcnow(),

            signal=signal,

            payload=payload,

            source=payload.get(
                "source",
                "Laravel",
            ),

        )
