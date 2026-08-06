from datetime import datetime

from tos.models.simulation_account import SimulationAccount
from tos.models.simulation_clock import SimulationClock
from tos.models.simulation_session import SimulationSession
from tos.models.simulation_state import SimulationState


class SimulationEngine:

    def initialize(

        self,

        balance: float = 400.0,

        expected_trades: int = 14,

    ) -> SimulationState:

        return SimulationState(

            account=SimulationAccount(

                balance=balance,

                peak_balance=balance,

                recovery_debt=0.0,

                session_profit=0.0,

                total_profit=0.0,

                total_drawdown=0.0,

            ),

            clock=SimulationClock(

                current_time=datetime.utcnow(),

            ),

            session=SimulationSession(

                expected_trades=expected_trades,

                completed_trades=0,

                wins=0,

                losses=0,

                active=True,

            ),

        )
