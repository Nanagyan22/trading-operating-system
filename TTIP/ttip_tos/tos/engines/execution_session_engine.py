from datetime import datetime

from tos.models.execution_session import ExecutionSessionState


class ExecutionSessionEngine:

    def _update_countdown(
        self,
        session,
    ):

        if not session.current_entry_time:

            session.countdown_seconds = 0
            return

        try:

            now = datetime.utcnow()

            parts = session.current_entry_time.split(":")

            target = now.replace(
                hour=int(parts[0]),
                minute=int(parts[1]),
                second=int(parts[2]) if len(parts) > 2 else 0,
                microsecond=0,
            )

            seconds = int(
                (target - now).total_seconds()
            )

            session.countdown_seconds = max(
                0,
                seconds,
            )

        except Exception:

            session.countdown_seconds = 0

    def current_event(
        self,
        state,
    ):

        if state.timeline is None:
            return None

        return state.timeline.current()

    def start(
        self,
        state,
    ):

        if state.execution_session is None:
            return state

        current = self.current_event(state)

        if current is None:
            return state

        state.execution_session.current_level = current.level
        state.execution_session.current_stake = current.stake
        state.execution_session.current_entry_time = current.timestamp

        self._update_countdown(
            state.execution_session,
        )

        state.execution_session.transition(
            ExecutionSessionState.WAITING_FOR_ENTRY,
            f"Waiting for M{current.level}.",
        )

        return state

    def completed(
        self,
        state,
    ):

        current = self.current_event(state)

        if current is not None:

            current.completed = True

            if state.broker_result:
                current.result = state.broker_result.status

        if (
            state.broker_result
            and hasattr(
                state.broker_result,
                "balance_after_trade",
            )
        ):

            state.execution_session.current_balance = (
                state.broker_result.balance_after_trade
            )

            state.account.balance = (
                state.broker_result.balance_after_trade
            )

        return state

    def recalculate(
        self,
        state,
    ):

        if (
            state.execution_session is None
            or state.broker_result is None
        ):
            return state

        state.execution_session.transition(
            ExecutionSessionState.RECALCULATING,
            "Refreshing account after broker settlement.",
        )

        return state

    def advance(
        self,
        state,
    ):

        if state.timeline is None:
            return state

        nxt = state.timeline.advance()

        if nxt is None:

            state.execution_session.transition(
                ExecutionSessionState.COMPLETED,
                "Execution session completed.",
            )

            state.execution_session.countdown_seconds = 0

            return state

        state.execution_session.current_level = nxt.level
        state.execution_session.current_stake = nxt.stake
        state.execution_session.current_entry_time = nxt.timestamp

        self._update_countdown(
            state.execution_session,
        )

        state.execution_session.transition(
            ExecutionSessionState.WAITING_FOR_ENTRY,
            f"Waiting for M{nxt.level}.",
        )

        return state
