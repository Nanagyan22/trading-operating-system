from tos.models.trade_command import TradeCommand


class TradeCommandBuilder:

    def build_from_event(
        self,
        state,
        event,
    ):

        if state.runtime_account is None:

            raise RuntimeError(
                "Runtime account has not been assigned."
            )

        if event is None:

            raise RuntimeError(
                "Timeline event is required."
            )

        return TradeCommand(

            account_id=state.runtime_account.account_id,

            pair=event.pair,

            direction=event.direction,

            duration_seconds=state.signal.duration_seconds,

            entry_time=event.timestamp,

            martingale_1=state.signal.martingale_1,

            martingale_2=state.signal.martingale_2,

            martingale_3=state.signal.martingale_3,

            stake=event.stake,

            multiplier=state.strategy.multiplier,

            max_martingale=state.strategy.max_martingale,

            strategy=state.strategy.mode,

        )

    def build(self, state):

        if state.runtime_account is None:

            raise RuntimeError(
                "Runtime account has not been assigned."
            )

        current = None

        if state.timeline is not None:
            current = state.timeline.current()

        if current is None:

            raise RuntimeError(
                "Timeline contains no executable event."
            )

        return self.build_from_event(
            state,
            current,
        )
