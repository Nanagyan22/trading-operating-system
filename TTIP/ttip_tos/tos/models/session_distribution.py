from dataclasses import dataclass


@dataclass(slots=True)
class DistributionItem:

    wins: int

    rate: float


@dataclass(slots=True)
class LossDistribution:

    count: int

    rate: float


@dataclass(slots=True)
class SessionDistribution:

    direct: DistributionItem

    mg1: DistributionItem

    mg2: DistributionItem

    mg3: DistributionItem

    losses: LossDistribution
