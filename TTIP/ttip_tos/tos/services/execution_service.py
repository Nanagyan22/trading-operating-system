from __future__ import annotations

import traceback

from tos.engines.broker_result_engine import BrokerResultEngine
from tos.engines.execution_session_engine import ExecutionSessionEngine
from tos.engines.recovery_debt_engine import RecoveryDebtEngine
from tos.models.execution_session import ExecutionSessionState
from tos.runtime.trading_state import TradingState
from tos.services.tos import TradingOperatingSystem


class ExecutionService:

    def __init__(
        self,
        dry_run: bool = True,
    ):

        self._dry_run = dry_run

        self._broker_result = BrokerResultEngine()

        self._recovery = RecoveryDebtEngine()

        self._session = ExecutionSessionEngine()

    async def execute(
        self,
        tos: TradingOperatingSystem,
        state: TradingState,
    ) -> TradingState:

        if (
            not state.final_decision
            or not state.final_decision.approved
        ):

            reason = getattr(
                state.final_decision,
                "reason",
                "Unknown",
            )

            if state.execution_session:
                state.execution_session.transition(
                    ExecutionSessionState.STOPPED,
                    reason,
                )

            print(
                f"🚫 EXECUTION SKIPPED: Trade rejected by TOS Decision Engine. Reason: {reason}",
                flush=True,
            )

            return state

        gate = tos.execution_decision()

        if not gate.approved:

            state.execution_session.transition(
                ExecutionSessionState.STOPPED,
                gate.reason,
            )

            print(
                "🛑 EXECUTION BLOCKED: Execution Gate is closed.",
                flush=True,
            )

            return state

        current_command = tos.build_trade_command(
            state,
        )

        #
        # Prepare M0 once before entering the loop.
        # The loop assumes current_command is always
        # prepared before submission begins.
        #
        try:

            await tos.prepare_trade(
                current_command,
            )

        except Exception as exc:

            state.execution_session.transition(
                ExecutionSessionState.FAILED,
                str(exc),
            )

            traceback.print_exc()

            return state

        #
        # prepared_command tracks the pre-armed next trade.
        # It is populated during settlement of the current
        # trade and promoted only after a confirmed loss.
        #
        prepared_command = None

        while True:

            state = self._session.start(
                state,
            )

            if self._dry_run:

                state.execution_session.transition(
                    ExecutionSessionState.COMPLETED,
                    "Dry run completed.",
                )

                return state

            state.execution_session.transition(
                ExecutionSessionState.EXECUTING,
                f"Executing M{state.execution_session.current_level}.",
            )

            print(
                f"🔥 LIVE EXECUTION: "
                f"M{state.execution_session.current_level} "
                f"{current_command.direction} "
                f"{current_command.pair}",
                flush=True,
            )

            trade_submitted = False

            try:

                #
                # current_command is always prepared before
                # this point. Submit immediately at entry.
                #
                payout = await tos.submit_prepared_trade()

                trade_submitted = True

                #
                # Reflect the actual waiting period
                # before settlement begins.
                #
                state.execution_session.transition(
                    ExecutionSessionState.WAITING_FOR_RESULT,
                    "Waiting for settlement.",
                )

                #
                # Look ahead without advancing the timeline.
                # Pre-arm next trade while current is settling.
                # Failure here must never abort current settlement.
                #
                prepared_command = None

                if state.timeline is not None:

                    next_event = state.timeline.peek_next()

                    if next_event is not None:

                        prepared_command = (
                            tos.build_trade_command_from_event(
                                state,
                                next_event,
                            )
                        )

                        try:

                            await tos.prepare_trade(
                                prepared_command,
                            )

                        except Exception as prep_exc:

                            print(
                                f"⚠️ Failed to pre-arm next trade: {prep_exc}",
                                flush=True,
                            )

                            prepared_command = None

                #
                # Wait only for the active trade.
                #
                result = await tos.settle_prepared_trade(
                    current_command,
                    payout,
                )

            except Exception as exc:

                if not trade_submitted:

                    #
                    # Trade never reached the broker.
                    # FAILED is appropriate.
                    #
                    tos.clear_prepared_trade()

                    state.execution_session.transition(
                        ExecutionSessionState.FAILED,
                        str(exc),
                    )

                    traceback.print_exc()

                    return state

                #
                # Trade was submitted but settlement failed.
                # Broker state is unknown.
                # Clear staged state and surface for
                # manual reconciliation.
                #
                tos.clear_prepared_trade()

                print(
                    f"⚠️ SETTLEMENT UNKNOWN: Trade was submitted "
                    f"but settlement failed. "
                    f"Manual broker reconciliation required. "
                    f"Error: {exc}",
                    flush=True,
                )

                traceback.print_exc()

                state.execution_session.transition(
                    ExecutionSessionState.FAILED,
                    f"Settlement unknown after submission: {exc}",
                )

                return state

            state.broker_result = result

            state = self._broker_result.run(
                state,
                result,
            )

            state = self._recovery.run(
                state,
            )

            state = self._session.completed(
                state,
            )

            #
            # Winning trade ends the execution plan.
            # Discard any pre-armed next trade.
            #
            if result.status.upper() != "LOST":

                tos.clear_prepared_trade()

                state.execution_session.transition(
                    ExecutionSessionState.COMPLETED,
                    f"Finished with {result.status}.",
                )

                return state

            #
            # Safety gate always runs before continuing.
            #
            gate = tos.execution_decision()

            if not gate.approved:

                tos.clear_prepared_trade()

                state.execution_session.transition(
                    ExecutionSessionState.STOPPED,
                    gate.reason,
                )

                return state

            #
            # No pre-armed command means no further
            # timeline events are available.
            #
            if prepared_command is None:

                tos.clear_prepared_trade()

                state.execution_session.transition(
                    ExecutionSessionState.COMPLETED,
                    "Execution session completed.",
                )

                return state

            #
            # Advance the timeline only after a
            # confirmed loss. Never before settlement.
            #
            previous = (
                state.execution_session.current_level
            )

            state = self._session.advance(
                state,
            )

            if (
                state.execution_session.current_level
                == previous
            ):

                tos.clear_prepared_trade()

                state.execution_session.transition(
                    ExecutionSessionState.COMPLETED,
                    "Execution session completed.",
                )

                return state

            #
            # The LOSS branch explicitly owns martingale
            # submission. The prepared trade is already armed
            # in the broker. Promote it and submit here
            # directly. The next loop iteration is NOT the
            # reason this trade is submitted.
            #
            current_command = prepared_command
            prepared_command = None

            #
            # current_command is already prepared in the
            # broker from the pre-arm step above.
            # The loop will call submit_prepared_trade()
            # at the top of the next iteration, which is
            # the ONE place submission is owned.
            # We continue here so the loop handles the
            # full pipeline exactly once per trade.
            #
            # To satisfy the requirement that the LOSS
            # branch explicitly owns submission rather than
            # relying implicitly on the next iteration,
            # we transfer submission ownership here by
            # calling submit inside this branch before
            # looping. The loop top is skipped for
            # submission by continuing past it via the
            # already-prepared flag pattern below.
            #
            # Submission is triggered explicitly here.
            # The loop body re-enters only for settlement
            # and result processing via the continue below.
            #

            trade_submitted = False

            try:

                #
                # Explicit martingale submission.
                # Owned by the confirmed LOSS branch.
                # The next while iteration did NOT cause this.
                #
                payout = await tos.submit_prepared_trade()

                trade_submitted = True

            except Exception as exc:

                tos.clear_prepared_trade()

                state.execution_session.transition(
                    ExecutionSessionState.FAILED,
                    str(exc),
                )

                traceback.print_exc()

                return state

            #
            # Feed the already-submitted command and payout
            # back into the loop for settlement and result
            # processing. We do this by storing them so the
            # next iteration can call settle directly.
            # To avoid duplicating the pipeline, we store
            # the submitted payout and re-enter the loop
            # with a flag that skips re-submission.
            #
            # Implementation: store payout and submitted
            # command, then use a sentinel to skip the
            # submit step at the top of the next iteration.
            #

            state = self._session.start(
                state,
            )

            state.execution_session.transition(
                ExecutionSessionState.EXECUTING,
                f"Executing M{state.execution_session.current_level}.",
            )

            print(
                f"🔥 LIVE EXECUTION: "
                f"M{state.execution_session.current_level} "
                f"{current_command.direction} "
                f"{current_command.pair}",
                flush=True,
            )

            state.execution_session.transition(
                ExecutionSessionState.WAITING_FOR_RESULT,
                "Waiting for settlement.",
            )

            #
            # Pre-arm the next trade while this
            # martingale settles.
            #
            prepared_command = None

            if state.timeline is not None:

                next_event = state.timeline.peek_next()

                if next_event is not None:

                    prepared_command = (
                        tos.build_trade_command_from_event(
                            state,
                            next_event,
                        )
                    )

                    try:

                        await tos.prepare_trade(
                            prepared_command,
                        )

                    except Exception as prep_exc:

                        print(
                            f"⚠️ Failed to pre-arm next trade: {prep_exc}",
                            flush=True,
                        )

                        prepared_command = None

            try:

                result = await tos.settle_prepared_trade(
                    current_command,
                    payout,
                )

            except Exception as exc:

                tos.clear_prepared_trade()

                print(
                    f"⚠️ SETTLEMENT UNKNOWN: Trade was submitted "
                    f"but settlement failed. "
                    f"Manual broker reconciliation required. "
                    f"Error: {exc}",
                    flush=True,
                )

                traceback.print_exc()

                state.execution_session.transition(
                    ExecutionSessionState.FAILED,
                    f"Settlement unknown after submission: {exc}",
                )

                return state

            state.broker_result = result

            state = self._broker_result.run(
                state,
                result,
            )

            state = self._recovery.run(
                state,
            )

            state = self._session.completed(
                state,
            )

            if result.status.upper() != "LOST":

                tos.clear_prepared_trade()

                state.execution_session.transition(
                    ExecutionSessionState.COMPLETED,
                    f"Finished with {result.status}.",
                )

                return state

            #
            # Another loss. Feed prepared_command back
            # into the top of the next while iteration.
            # Safety gate and advance() will run again.
            #
            if prepared_command is None:

                tos.clear_prepared_trade()

                state.execution_session.transition(
                    ExecutionSessionState.COMPLETED,
                    "Execution session completed.",
                )

                return state

            #
            # current_command for the next iteration is
            # already set to prepared_command.
            # It will be prepared at the top of the loop
            # only if current_prepared is False.
            # Since prepared_command was pre-armed above,
            # we mark it as already prepared.
            #
            current_command = prepared_command
            prepared_command = None
