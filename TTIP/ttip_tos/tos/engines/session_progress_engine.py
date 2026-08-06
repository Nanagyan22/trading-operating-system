from tos.models.session_progress import SessionProgress


class SessionProgressEngine:

    def run(
        self,
        state,
    ):

        #
        # Preserve the active session progress.
        # Progress is initialized once and then
        # updated by BrokerResultEngine after each
        # settled trade.
        #
        if state.progress is not None:

            if state.session_budget is not None:
                state.progress.remaining_budget = (
                    state.session_budget.remaining_budget
                )

            return state

        state.progress = SessionProgress(

            trades_completed=0,

            wins=0,

            losses=0,

            direct_wins=0,

            mg1_wins=0,

            mg2_wins=0,

            mg3_wins=0,

            current_win_streak=0,

            current_loss_streak=0,

            longest_win_streak=0,

            longest_loss_streak=0,

            current_profit=0.0,

            current_loss=0.0,

            remaining_budget=(
                state.session_budget.remaining_budget
                if state.session_budget is not None
                else 0.0
            ),

        )

        return state
