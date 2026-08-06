from datetime import datetime

from analytics.models.decision_request import DecisionRequest


class DecisionRequestMapper:

    def map(
        self,
        signal,
    ) -> DecisionRequest:

        hour = int(
            signal.entry_time.split(":")[0]
        )

        weekday = datetime.utcnow().strftime("%A")

        return DecisionRequest(

            pair=signal.pair,

            direction=signal.direction,

            session=signal.session,

            weekday=weekday,

            hour=hour,

            trade_position=1,

            live=signal.live,

        )
