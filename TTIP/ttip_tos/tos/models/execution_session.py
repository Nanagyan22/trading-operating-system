from dataclasses import dataclass, field
from datetime import datetime
from enum import Enum


class ExecutionSessionState(Enum):

    CREATED = "CREATED"

    PREPARING = "PREPARING"

    WAITING_FOR_ENTRY = "WAITING_FOR_ENTRY"

    EXECUTING = "EXECUTING"

    WAITING_FOR_RESULT = "WAITING_FOR_RESULT"

    RECALCULATING = "RECALCULATING"

    COMPLETED = "COMPLETED"

    FAILED = "FAILED"

    STOPPED = "STOPPED"


@dataclass(slots=True)
class ExecutionSession:

    session_id: str

    state: ExecutionSessionState = ExecutionSessionState.CREATED

    current_level: int = 0

    current_timeline_index: int = 0

    current_balance: float = 0.0

    current_stake: float = 0.0

    current_entry_time: str | None = None

    countdown_seconds: int = 0

    started_at: datetime = field(default_factory=datetime.utcnow)

    updated_at: datetime = field(default_factory=datetime.utcnow)

    completed_at: datetime | None = None

    last_message: str = ""

    def transition(
        self,
        state: ExecutionSessionState,
        message: str = "",
    ):

        self.state = state

        self.updated_at = datetime.utcnow()

        if message:
            self.last_message = message

        if state in (
            ExecutionSessionState.COMPLETED,
            ExecutionSessionState.FAILED,
            ExecutionSessionState.STOPPED,
        ):
            self.completed_at = self.updated_at
