from tos.models.simulation_account import SimulationAccount
from tos.models.simulation_clock import SimulationClock
from tos.models.simulation_session import SimulationSession
from tos.simulation.ledger_engine import (
    SimulationLedgerEngine,
)
from tos.simulation.runtime_state import RuntimeState


class SimulationRuntime:

    def initialize(
        self,
        starting_balance=400.0,
        expected_trades=14,
    ):

        ledger = (
            SimulationLedgerEngine()
            .initialize(starting_balance)
        )

        return RuntimeState(

            account=SimulationAccount(

                balance=starting_balance,

                peak_balance=starting_balance,

                recovery_debt=0.0,

                session_profit=0.0,

                total_profit=0.0,

                total_drawdown=0.0,

            ),

            session=SimulationSession(

                expected_trades=expected_trades,

                completed_trades=0,

                wins=0,

                losses=0,

                active=True,

            ),

            clock=SimulationClock(

                current_time=None,

            ),

            ledger=ledger,

        )
