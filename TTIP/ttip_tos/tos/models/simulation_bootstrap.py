from dataclasses import dataclass


@dataclass(slots=True)
class SimulationBootstrap:

    history: object

    analytics: object

    policy: object
