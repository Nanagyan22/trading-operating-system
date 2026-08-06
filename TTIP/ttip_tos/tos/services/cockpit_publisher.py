import json
from dataclasses import asdict, is_dataclass
from datetime import datetime, timezone

import redis


class CockpitPublisher:

    REDIS_KEY = "ttip:cockpit:snapshot"

    def __init__(
        self,
        host="127.0.0.1",
        port=6379,
        db=0,
        password=None,
    ):
        self.redis = redis.Redis(
            host=host,
            port=port,
            db=db,
            password=password,
            decode_responses=True,
        )

    def publish(self, runtime, state):

        session = self._convert(state.execution_session)

        payload = {
            "schema": "cockpit.v2",

            "published_at": datetime.now(
                timezone.utc,
            ).isoformat(),

            "status": runtime.controller.status().mode.value.lower(),

            "execution_session": session,

            "timeline": (
                self._convert(state.timeline)
                if state.timeline
                else None
            ),

            "current_timeline_event": (
                self._convert(state.timeline.current())
                if state.timeline
                and state.timeline.current()
                else None
            ),

            "broker_result": (
                self._convert(state.broker_result)
                if state.broker_result
                else None
            ),

            "trading_state": self._convert(state),

            "analytics_snapshot": self._convert(
                state.analytics_snapshot,
            ),

            "decision_snapshot": self._convert(
                state.decision_snapshot,
            ),

            "system": {

                "telegram": "online",

                "broker": "online",

                "database": "online",

                "redis": "online",

                "analytics": "online",

                "tos": "online",

            },

        }

        self.redis.set(
            self.REDIS_KEY,
            json.dumps(
                payload,
                default=str,
            ),
        )

    def _convert(
        self,
        obj,
    ):

        if obj is None:
            return None

        if is_dataclass(obj):
            return asdict(obj)

        if isinstance(obj, dict):
            return obj

        if hasattr(obj, "__dict__"):
            return obj.__dict__

        return obj
