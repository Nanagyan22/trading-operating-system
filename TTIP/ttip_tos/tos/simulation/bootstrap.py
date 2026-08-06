from tos.bootstrap.analytics import bootstrap

bootstrap()

from analytics.policy.library import (
    PolicyLibrary,
)
from analytics.services.analytics_builder import (
    AnalyticsBuilder,
)
from analytics.services.trade_service import (
    TradeService,
)

from tos.models.simulation_bootstrap import (
    SimulationBootstrap,
)


class SimulationBootstrapEngine:

    def initialize(
        self,
    ) -> SimulationBootstrap:

        service = TradeService()

        history = service.history()

        analytics = AnalyticsBuilder(
            history,
        ).build()

        policy = PolicyLibrary().all()[0]

        return SimulationBootstrap(

            history=history,

            analytics=analytics,

            policy=policy,

        )
