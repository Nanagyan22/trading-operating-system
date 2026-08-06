from datetime import datetime

from tos.models.timeline import Timeline
from tos.models.timeline_event import TimelineEvent


class TimelineEngine:

    def append(
        self,
        state,
        event: str,
        details: str,
    ):

        if state.timeline is None:
            state.timeline = Timeline()

        state.timeline.events.append(

            TimelineEvent(

                timestamp=datetime.utcnow().isoformat(),

                event=event,

                details=details,

            )

        )

        return state

    def schedule(
        self,
        state,
    ):

        if state.timeline is None:
            state.timeline = Timeline()

        signal = state.signal
        plan = state.martingale

        schedule = [

            (
                0,
                signal.entry_time,
                getattr(plan, "m0", 0.0),
            ),

            (
                1,
                getattr(signal, "martingale_1", None),
                getattr(plan, "m1", 0.0),
            ),

            (
                2,
                getattr(signal, "martingale_2", None),
                getattr(plan, "m2", 0.0),
            ),

            (
                3,
                getattr(signal, "martingale_3", None),
                getattr(plan, "m3", 0.0),
            ),

        ]

        for level, entry_time, stake in schedule:

            if not entry_time:
                continue

            state.timeline.events.append(

                TimelineEvent(

                    timestamp=entry_time,

                    event="TRADE",

                    details=f"M{level}",

                    level=level,

                    pair=signal.pair,

                    direction=signal.direction,

                    stake=stake,

                )

            )

        return state
