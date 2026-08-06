from dataclasses import dataclass


@dataclass(slots=True)
class MissionState:

    objective: str

    progress: float

    expected_completion: float

    status: str
