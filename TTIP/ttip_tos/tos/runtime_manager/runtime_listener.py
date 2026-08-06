from __future__ import annotations

from .runtime_command import RuntimeCommand
from .runtime_command_mapper import RuntimeCommandMapper
from .runtime_manager import RuntimeManager


class RuntimeListener:

    def __init__(
        self,
        manager: RuntimeManager,
    ):

        self._manager = manager

        self._mapper = RuntimeCommandMapper()

    def receive(
        self,
        payload: dict,
    ):

        command = RuntimeCommand(**payload)

        request = self._mapper.map(command)

        self._manager.submit_request(request)

        return request
