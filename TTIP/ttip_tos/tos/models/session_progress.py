from dataclasses import dataclass


@dataclass(slots=True)
class SessionProgress:

    trades_completed: int

    wins: int

    losses: int

    direct_wins: int

    mg1_wins: int

    mg2_wins: int

    mg3_wins: int

    current_win_streak: int

    current_loss_streak: int

    longest_win_streak: int

    longest_loss_streak: int

    current_profit: float

    current_loss: float

    remaining_budget: float

    @property
    def direct_win_rate(self):

        return (
            self.direct_wins / self.trades_completed * 100
            if self.trades_completed else 0.0
        )

    @property
    def mg1_rate(self):

        return (
            self.mg1_wins / self.trades_completed * 100
            if self.trades_completed else 0.0
        )

    @property
    def mg2_rate(self):

        return (
            self.mg2_wins / self.trades_completed * 100
            if self.trades_completed else 0.0
        )

    @property
    def mg3_rate(self):

        return (
            self.mg3_wins / self.trades_completed * 100
            if self.trades_completed else 0.0
        )

    @property
    def loss_rate(self):

        return (
            self.losses / self.trades_completed * 100
            if self.trades_completed else 0.0
        )
