from __future__ import annotations

from tos.broker.pocket_option.executor import PocketOptionExecutor
from tos.services.runtime_controller import RuntimeController
from tos.services.tos import TradingOperatingSystem
from tos.services.bot_status_publisher import BotStatusPublisher

from .account_runtime import AccountRuntime
from .runtime_registry import RuntimeRegistry
from .runtime_worker import RuntimeWorker


class RuntimeManager:

    def __init__(self):

        self._registry = RuntimeRegistry()
        self._publisher = BotStatusPublisher()

    def registry(self):

        return self._registry

    def get_or_create(
        self,
        account_id: int,
    ):

        runtime = self._registry.get(account_id)

        if runtime is not None:

            runtime.touch()

            return runtime

        controller = RuntimeController()

        # 🔥 FIX: Turn headless=False so it physically pops up on your screen!
        executor = PocketOptionExecutor(headless=False)

        runtime = AccountRuntime(
            account_id=account_id,
            controller=controller,
            executor=executor,
        )

        worker = RuntimeWorker(runtime)

        worker.start()

        runtime.worker = worker

        self._registry.add(runtime)

        return runtime

    def submit_request(
        self,
        request,
    ):

        runtime = self.get_or_create(
            request.account_id
        )

        runtime.queue.push(request)

    def next_signal(
        self,
        account_id: int,
    ):

        runtime = self.get_or_create(account_id)

        if runtime.queue.empty():
            return None

        runtime.touch()

        return runtime.queue.pop()

    def pause(
        self,
        account_id: int,
        changed_by="Dashboard",
    ):

        runtime = self.get_or_create(account_id)

        runtime.controller.pause(changed_by=changed_by)

        runtime.touch()

        self._publisher.publish(runtime)

    def resume(
        self,
        account_id: int,
        changed_by="Dashboard",
    ):

        runtime = self.get_or_create(account_id)

        runtime.controller.resume(changed_by=changed_by)

        runtime.touch()

        self._publisher.publish(runtime)

    def emergency_stop(
        self,
        account_id: int,
        changed_by="Dashboard",
    ):

        runtime = self.get_or_create(account_id)

        runtime.controller.emergency_stop(
            changed_by=changed_by,
        )

        runtime.touch()

        self._publisher.publish(runtime)

    def remove(
        self,
        account_id: int,
    ):

        runtime = self._registry.remove(account_id)

        if runtime is None:
            return False

        if runtime.worker is not None:
            runtime.worker.stop()

        return True
