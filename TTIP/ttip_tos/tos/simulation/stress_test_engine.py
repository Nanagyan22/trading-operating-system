from statistics import mean

from tos.models.account_state import AccountState
from tos.models.runtime_signal import RuntimeSignal
from tos.models.stress_test_report import StressTestReport
from tos.runtime.trading_state import TradingState
from tos.simulation.simulation_runner import (
    SimulationRunner,
)


class StressTestEngine:

    def run(
        self,
        history,
        tos,
        simulations=5000,
    ):

        runner = SimulationRunner()

        balances = []

        profits = []

        profitable = 0

        for _ in range(simulations):

            state = TradingState(

                account=AccountState(

                    balance=400,

                    reserved_capital=100,

                    recovery_debt=0,

                    session_profit=0,

                    daily_profit=0,

                ),

                signal=RuntimeSignal(

                    pair="EUR/USD",

                    direction="BUY",

                    duration_seconds=300,

                    entry_time="10:00:00",

                    session="MORNING",

                    live=False,

                ),

            )

            result = runner.run(

                history,

                tos,

                state,

                trades=14,

            )

            balances.append(
                result.ending_balance
            )

            profits.append(
                result.ending_balance - 400
            )

            if result.profitable:

                profitable += 1

        losing = simulations - profitable

        return StressTestReport(

            simulations=simulations,

            profitable_sessions=profitable,

            losing_sessions=losing,

            average_ending_balance=round(
                mean(balances),
                2,
            ),

            average_profit=round(
                mean(profits),
                2,
            ),

            best_balance=round(
                max(balances),
                2,
            ),

            worst_balance=round(
                min(balances),
                2,
            ),

            probability_of_profit=round(
                profitable / simulations * 100,
                2,
            ),

            survival_rate=round(

                sum(
                    b > 0
                    for b in balances
                )

                / simulations

                * 100,

                2,

            ),

        )
