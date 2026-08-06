from tos.models.account_sync import (
    AccountSync,
)


class AccountSyncEngine:

    def run(
        self,
        state,
        broker_balance,
    ):

        tos_balance = state.account.balance

        difference = round(

            broker_balance

            - tos_balance,

            2,

        )

        #
        # Broker is the source of truth.
        #
        state.account.balance = broker_balance

        #
        # Keep ExecutionSession synchronized with the broker.
        #
        if state.execution_session is not None:

            state.execution_session.current_balance = broker_balance

        state.account_sync = AccountSync(

            broker_balance=round(
                broker_balance,
                2,
            ),

            tos_balance=round(
                tos_balance,
                2,
            ),

            difference=difference,

            synchronized=abs(
                difference
            ) < 0.01,

        )

        return state
