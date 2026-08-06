import random

from tos.models.simulated_signal import (
    SimulatedSignal,
)


class SignalGenerator:

    def next_signal(
        self,
        history,
        trade_number: int,
    ) -> SimulatedSignal:

        trade = random.choice(
            history.all()
        )

        return SimulatedSignal(

            pair=trade.pair,

            direction=trade.direction,

            session=trade.session_name,

            hour=int(
                trade.telegram_timestamp[11:13]
            ),

            trade_position=trade_number,

            live=trade.live_session_uuid is not None,

        )
