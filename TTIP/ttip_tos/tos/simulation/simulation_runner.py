import sys
from pathlib import Path

analytics_root = (
    Path(__file__).resolve().parents[2]
    / "ttip_analytics"
)

if str(analytics_root) not in sys.path:
    sys.path.insert(0, str(analytics_root))

from analytics.models.session_probability import (
    SessionProbability,
)

from tos.engines.broker_result_engine import (
    BrokerResultEngine,
)
from tos.models.broker_result import (
    BrokerResult,
)
from tos.models.simulation_result import (
    SimulationResult,
)
from tos.services.trade_command_builder import (
    TradeCommandBuilder,
)
from tos.simulation.broker_simulator import (
    BrokerSimulator,
)
from tos.simulation.ledger_engine import (
    SimulationLedgerEngine,
)
from tos.simulation.signal_generator import (
    SignalGenerator,
)


class SimulationRunner:

    def run(
        self,
        history,
        tos,
        state,
        trades: int = 14,
    ) -> SimulationResult:

        probability = SessionProbability(

            session="SIM",

            trades=1000,

            direct_probability=49,

            mg1_probability=24,

            mg2_probability=13,

            mg3_probability=8,

            loss_probability=6,

            average_mg=0.91,

        )

        ledger_engine = SimulationLedgerEngine()

        ledger = ledger_engine.initialize(
            state.account.balance,
        )

        generator = SignalGenerator()

        broker = BrokerSimulator()

        broker_result_engine = BrokerResultEngine()

        for trade_number in range(1, trades + 1):

            signal = generator.next_signal(
                history,
                trade_number,
            )

            state.signal.pair = signal.pair
            state.signal.direction = signal.direction
            state.signal.session = signal.session
            state.signal.live = signal.live

            state.account.balance = ledger.current_balance
            state.account.recovery_debt = ledger.recovery_debt

            state = tos.initialize(state)
            state = tos.pipeline.run(state)

            command = TradeCommandBuilder().build(state)

            simulated = broker.execute(
                probability,
                command,
            )

            result = BrokerResult(

                trade_id=trade_number,

                status=simulated.result,

                profit_loss=simulated.profit_loss,

                martingale_level=simulated.martingale_level,

            )

            ledger = ledger_engine.apply(
                ledger,
                result,
            )

            state = broker_result_engine.run(
                state,
                result,
            )

        return SimulationResult(

            trades=ledger.trades,

            wins=ledger.wins,

            losses=ledger.losses,

            ending_balance=round(
                ledger.current_balance,
                2,
            ),

            recovery_debt=round(
                ledger.recovery_debt,
                2,
            ),

            profitable=(
                ledger.current_balance
                > ledger.starting_balance
            ),

        )
