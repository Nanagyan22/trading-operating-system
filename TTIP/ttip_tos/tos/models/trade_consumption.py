from dataclasses import dataclass


@dataclass(slots=True)
class TradeConsumption:

    stake: float

    remaining_budget: float

    budget_used_percent: float

    safe: bool
