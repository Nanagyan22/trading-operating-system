from statistics import mean

from tos.models.runtime_statistics import (
    RuntimeStatistics,
)
from tos.simulation.bootstrap import (
    SimulationBootstrapEngine,
)
from tos.simulation.runtime import (
    SimulationRuntime,
)
from tos.simulation.runtime_loop import (
    RuntimeLoop,
)
from tos.services.tos import (
    TradingOperatingSystem,
)


class RuntimeMonteCarlo:

    def run(
        self,
        sessions=500,
    ):

        bootstrap = (
            SimulationBootstrapEngine()
            .initialize()
        )

        balances = []

        profits = []

        profitable = 0

        tos = TradingOperatingSystem()

        from tos.simulation.ledger_engine import (
            SimulationLedgerEngine,
        )

        tos.ledger = SimulationLedgerEngine()

        def create_runtime_state(
            balance,
            signal,
            debt,
        ):

            from tos.models.account_state import (
                AccountState,
            )
            from tos.models.runtime_signal import (
                RuntimeSignal,
            )
            from tos.runtime.trading_state import (
                TradingState,
            )

            return TradingState(

                account=AccountState(

                    balance=balance,

                    reserved_capital=100,

                    recovery_debt=debt,

                    session_profit=0,

                    daily_profit=0,

                ),

                signal=RuntimeSignal(

                    pair=signal.pair,

                    direction=signal.direction,

                    duration_seconds=300,

                    entry_time="10:00:00",

                    session=signal.session,

                    live=signal.live,

                ),

            )

        tos.create_runtime_state = create_runtime_state

        runner = RuntimeLoop()

        for _ in range(sessions):

            runtime = SimulationRuntime().initialize(

                starting_balance=400,

                expected_trades=14,

            )

            runner.run(

                bootstrap.history,

                tos,

                runtime,

            )

            balance = runtime.ledger.current_balance

            profit = balance - 400

            balances.append(balance)

            profits.append(profit)

            if profit > 0:

                profitable += 1

        tos.close()

        return RuntimeStatistics(

            sessions=sessions,

            profitable_sessions=profitable,

            losing_sessions=sessions - profitable,

            average_balance=round(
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

            profit_probability=round(

                profitable
                / sessions
                * 100,

                2,

            ),

        )
