from tos.bootstrap.analytics import bootstrap

bootstrap()

from analytics.services.analytics_runtime_builder import (
    AnalyticsRuntimeBuilder,
)
from analytics.services.trade_service import TradeService

from tos.mappers.signal_context_mapper import (
    SignalContextMapper,
)


class AnalyticsGateway:

    def __init__(self):

        self._trade_service = TradeService()
        self._mapper = SignalContextMapper()
        self._runtime_builder = AnalyticsRuntimeBuilder()

    def load_runtime(
        self,
        signal,
    ):

        history = self._trade_service.history()

        signal_context = self._mapper.map(
            signal,
        )

        return self._runtime_builder.build(
            history,
            signal_context,
        )

    def close(self):

        self._trade_service.close()
