class BrokerResultEngine:

    def run(
        self,
        state,
        result,
    ):

        progress = state.progress

        progress.trades_completed += 1

        #
        # Broker is now the source of truth for balance.
        #
        state.account.balance = result.balance_after_trade

        if result.status == "WON":

            progress.wins += 1

            if result.martingale_level == 0:
                progress.direct_wins += 1

            elif result.martingale_level == 1:
                progress.mg1_wins += 1

            elif result.martingale_level == 2:
                progress.mg2_wins += 1

            elif result.martingale_level == 3:
                progress.mg3_wins += 1

            progress.current_win_streak += 1
            progress.current_loss_streak = 0

            if (
                progress.current_win_streak
                > progress.longest_win_streak
            ):
                progress.longest_win_streak = (
                    progress.current_win_streak
                )

            state.account.recovery_debt = max(
                0.0,
                state.account.recovery_debt
                - result.profit_loss,
            )

        elif result.status == "LOST":

            progress.losses += 1

            progress.current_loss_streak += 1
            progress.current_win_streak = 0

            if (
                progress.current_loss_streak
                > progress.longest_loss_streak
            ):
                progress.longest_loss_streak = (
                    progress.current_loss_streak
                )

            state.account.recovery_debt += abs(
                result.profit_loss
            )

        return state
