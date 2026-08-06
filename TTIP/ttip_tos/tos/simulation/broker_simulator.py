from analytics.simulation.net_outcome_calculator import (
    NetOutcomeCalculator,
)
from analytics.simulation.transition_simulator import (
    TransitionSimulator,
)

from tos.models.simulated_broker_result import (
    SimulatedBrokerResult,
)


class BrokerSimulator:

    def __init__(self):

        self._transition = TransitionSimulator()

        self._calculator = NetOutcomeCalculator()

    def execute(

        self,

        session_probability,

        trade_command,

        payout: float = 0.85,

    ) -> SimulatedBrokerResult:

        level = self._transition.run(
            session_probability,
        )

        pnl = self._calculator.calculate(

            base_stake=trade_command.stake,

            multiplier=trade_command.multiplier,

            level=level,

            payout=payout,

        )

        return SimulatedBrokerResult(

            result=(
                "LOSS"
                if level == 4
                else "WIN"
            ),

            martingale_level=level,

            profit_loss=pnl,

        )
