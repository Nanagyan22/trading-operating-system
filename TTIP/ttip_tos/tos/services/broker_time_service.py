from __future__ import annotations

from dataclasses import dataclass
from datetime import datetime, timedelta, timezone


BROKER_UTC_OFFSET = -4


@dataclass(frozen=True, slots=True)
class BrokerTimeSnapshot:
    broker_now: datetime
    target_broker: datetime
    target_utc: datetime

    @property
    def target_timestamp(self) -> float:
        return self.target_utc.timestamp()

    @property
    def seconds_until_target(self) -> int:
        return max(
            0,
            int((self.target_utc - datetime.now(timezone.utc)).total_seconds()),
        )

    @property
    def expired(self) -> bool:
        return self.target_broker < self.broker_now


def resolve_entry_time(entry_time: str) -> BrokerTimeSnapshot:
    """
    Resolves a HH:MM or HH:MM:SS signal into the broker's UTC-4 clock.

    Business rules:
      - Signals are expressed in UTC-4.
      - Entry occurs exactly at HH:MM:00 unless seconds are supplied.
      - Expiration is evaluated against the broker clock.
    """

    parts = entry_time.split(":")

    if len(parts) == 2:
        hour, minute = map(int, parts)
        second = 0
    elif len(parts) == 3:
        hour, minute, second = map(int, parts)
    else:
        raise ValueError(f"Invalid entry_time '{entry_time}'")

    now_utc = datetime.now(timezone.utc)

    broker_now = (
        now_utc + timedelta(hours=BROKER_UTC_OFFSET)
    ).replace(tzinfo=None)

    target_broker = broker_now.replace(
        hour=hour,
        minute=minute,
        second=second,
        microsecond=0,
    )

    target_utc = (
        target_broker - timedelta(hours=BROKER_UTC_OFFSET)
    ).replace(tzinfo=timezone.utc)

    return BrokerTimeSnapshot(
        broker_now=broker_now,
        target_broker=target_broker,
        target_utc=target_utc,
    )
