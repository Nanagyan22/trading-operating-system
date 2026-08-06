import json
import os
from datetime import datetime, timezone

import redis


class BotStatusPublisher:

    REDIS_KEY = "bot_status:global"

    def __init__(self):
        self.redis = redis.Redis(
            host="127.0.0.1",
            port=6379,
            decode_responses=True,
        )

    def publish(self, runtime):

        status = runtime.controller.status()

        payload = {

            "status": status.mode.value.lower(),

            "heartbeat_at": datetime.now(
                timezone.utc
            ).isoformat(),

            "pid": os.getpid(),

            "version": "runtime-v2",

            "last_signal_at": (
                runtime.last_activity.isoformat()
                if runtime.last_activity
                else None
            ),

        }

        self.redis.set(
            self.REDIS_KEY,
            json.dumps(payload),
        )
