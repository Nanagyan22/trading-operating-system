from tos.models.simulation_decision import (
    SimulationDecision,
)


class TradeSelector:

    def decide(
        self,
        state,
    ) -> SimulationDecision:

        if not state.final_decision.approved:

            return SimulationDecision(

                trade=False,

                reason=state.final_decision.reason,

            )

        recommendation = (
            state.decision_snapshot.recommendation
        )

        if recommendation == "SKIP":

            return SimulationDecision(

                trade=False,

                reason="Analytics recommended SKIP.",

            )

        if recommendation == "LIMIT":

            return SimulationDecision(

                trade=False,

                reason="Limited opportunity.",

            )

        return SimulationDecision(

            trade=True,

            reason="Trade approved.",

        )
