from datetime import datetime

from tos.models.runtime_signal import RuntimeSignal

from .runtime_command import RuntimeCommand
from .runtime_request import RuntimeRequest


class RuntimeCommandMapper:

    def map(
        self,
        command: RuntimeCommand,
    ) -> RuntimeRequest:

        return RuntimeRequest(

            account_id=command.account_id,

            signal=RuntimeSignal(

                pair=command.pair,

                direction=command.direction,

                duration_seconds=command.duration_seconds,

                entry_time=command.entry_time,

                martingale_1=command.martingale_1,

                martingale_2=command.martingale_2,

                martingale_3=command.martingale_3,

                session=command.session,

                live=command.live,

            ),

            received_at=datetime.utcnow(),

            source=command.source,

        )
