from dataclasses import dataclass


@dataclass(slots=True)
class RuntimeAccount:

    account_id: int

    user_id: int | None = None

    broker: str = "PocketOption"

    mode: str = "DEMO"
