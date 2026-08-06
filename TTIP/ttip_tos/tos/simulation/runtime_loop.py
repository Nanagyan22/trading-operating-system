import sys
from pathlib import Path

analytics_root = (
    Path(__file__).resolve().parents[2]
    / "ttip_analytics"
)

if str(analytics_root) not in sys.path:
    sys.path.insert(0, str(analytics_root))

from analytics.models.session_probability import SessionProbability

from tos.engines.final_decision_engine import FinalDecisionEngine
from tos.models.broker_result import BrokerResult
from tos.models.trade_cycle import TradeCycle
from tos.services.trade_command_builder import TradeCommandBuilder
from tos.simulation.broker_simulator import BrokerSimulator
from tos.simulation.signal_generator import SignalGenerator
from tos.simulation.simulated_inspection import SimulatedInspectionEngine
from tos.simulation.trade_selector import TradeSelector


class RuntimeLoop:

    def run(
        self,
        history,
        tos,
        runtime,
    ):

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

        generator = SignalGenerator()
        broker = BrokerSimulator()
        selector = TradeSelector()
        inspection = SimulatedInspectionEngine()
        final = FinalDecisionEngine()

        cycles = []

        for trade_number in range(
            1,
            runtime.session.expected_trades + 1,
        ):

            signal = generator.next_signal(
                history,
                trade_number,
            )

            runtime.account.balance = runtime.ledger.current_balance

            state = tos.create_runtime_state(
                runtime.account.balance,
                signal,
                runtime.ledger.recovery_debt,
            )

            state = tos.initialize(state)

            state = tos.pipeline.run(state)

            state = inspection.run(state)

            state = final.run(state)

            decision = selector.decide(state)

            if not decision.trade:

                cycles.append(
                    TradeCycle(
                        trade_number=trade_number,
                        pair=signal.pair,
                        direction=signal.direction,
                        result="SKIPPED",
                        profit_loss=0.0,
                        balance=runtime.ledger.current_balance,
                    )
                )
                continue

            command = TradeCommandBuilder().build(state)

            simulated = broker.execute(
                probability,
                command,
            )

            broker_result = BrokerResult(
                trade_id=trade_number,
                status=simulated.result,
                profit_loss=simulated.profit_loss,
                martingale_level=simulated.martingale_level,
            )

            runtime.ledger = tos.ledger.apply(
                runtime.ledger,
                broker_result,
            )

            cycles.append(
                TradeCycle(
                    trade_number=trade_number,
                    pair=signal.pair,
                    direction=signal.direction,
                    result=broker_result.status,
                    profit_loss=broker_result.profit_loss,
                    balance=runtime.ledger.current_balance,
                )
            )

        return cycles
