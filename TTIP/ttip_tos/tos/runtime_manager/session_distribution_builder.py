from tos.models.session_distribution import (
    DistributionItem,
    LossDistribution,
    SessionDistribution,
)


class SessionDistributionBuilder:

    def build(self, progress):

        return SessionDistribution(

            direct=DistributionItem(

                wins=progress.direct_wins,

                rate=progress.direct_win_rate,

            ),

            mg1=DistributionItem(

                wins=progress.mg1_wins,

                rate=progress.mg1_rate,

            ),

            mg2=DistributionItem(

                wins=progress.mg2_wins,

                rate=progress.mg2_rate,

            ),

            mg3=DistributionItem(

                wins=progress.mg3_wins,

                rate=progress.mg3_rate,

            ),

            losses=LossDistribution(

                count=progress.losses,

                rate=progress.loss_rate,

            ),

        )
