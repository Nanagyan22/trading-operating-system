from __future__ import annotations

from .runtime_listener import RuntimeListener
from .runtime_manager import RuntimeManager


class RuntimeDispatcher:

    def __init__(self):

        self._manager = RuntimeManager()

        self._listener = RuntimeListener(
            self._manager,
        )

    @property
    def manager(self):

        return self._manager

    def dispatch(
        self,
        payload: dict,
    ):

        return self._listener.receive(
            payload,
        )
