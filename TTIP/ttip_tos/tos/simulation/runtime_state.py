from dataclasses import dataclass

from tos.models.simulation_account import SimulationAccount
from tos.models.simulation_clock import SimulationClock
from tos.models.simulation_ledger import SimulationLedger
from tos.models.simulation_session import SimulationSession


@dataclass(slots=True)
class RuntimeState:

    account: SimulationAccount

    session: SimulationSession

    clock: SimulationClock

    ledger: SimulationLedger
