from dataclasses import dataclass

from tos.models.runtime_status import RuntimeMode
from tos.services.runtime_controller import RuntimeController


@dataclass(slots=True)
class ExecutionDecision:

    approved: bool

    reason: str


class ExecutionGate:

    def __init__(
        self,
        controller: RuntimeController,
    ):

        self._controller = controller

    def authorize(self):

        status = self._controller.status()

        if status.mode == RuntimeMode.EMERGENCY_STOP:

            return ExecutionDecision(

                approved=False,

                reason="EMERGENCY STOP",

            )

        if status.mode == RuntimeMode.PAUSED:

            return ExecutionDecision(

                approved=False,

                reason="TRADING PAUSED",

            )

        return ExecutionDecision(

            approved=True,

            reason="RUNNING",

        )
