from datetime import datetime

from analytics.models.decision_request import (
    DecisionRequest,
)


class SignalContextMapper:

    def map(
        self,
        signal,
    ) -> DecisionRequest:

        return DecisionRequest(

            pair=signal.pair,

            direction=signal.direction,

            session=signal.session,

            weekday=datetime.utcnow().strftime("%A"),

            hour=int(
                signal.entry_time.split(":")[0]
            ),

            trade_position=1,

            live=signal.live,

        )
