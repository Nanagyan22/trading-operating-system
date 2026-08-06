from tos.models.simulation_ledger import (
    SimulationLedger,
)


class SimulationLedgerEngine:

    def initialize(
        self,
        balance: float,
    ) -> SimulationLedger:

        return SimulationLedger(

            starting_balance=balance,

            current_balance=balance,

            total_profit=0.0,

            total_loss=0.0,

            recovery_debt=0.0,

            trades=0,

            wins=0,

            losses=0,

        )

    def apply(
        self,
        ledger,
        broker_result,
    ):

        ledger.trades += 1

        ledger.current_balance += broker_result.profit_loss

        if broker_result.status == "WIN":

            ledger.wins += 1

            ledger.total_profit += broker_result.profit_loss

            ledger.recovery_debt = max(
                0.0,
                ledger.recovery_debt
                - broker_result.profit_loss,
            )

        else:

            ledger.losses += 1

            ledger.total_loss += abs(
                broker_result.profit_loss
            )

            ledger.recovery_debt += abs(
                broker_result.profit_loss
            )

        return ledger
