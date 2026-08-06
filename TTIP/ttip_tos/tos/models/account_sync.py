from dataclasses import dataclass


@dataclass(slots=True)
class AccountSync:

    broker_balance: float

    tos_balance: float

    difference: float

    synchronized: bool
