from datetime import datetime

from tos.models.audit_log import AuditLog
from tos.models.audit_record import AuditRecord


class AuditEngine:

    def run(self, state):

        if not hasattr(state, "audit") or state.audit is None:

            state.audit = AuditLog()

        state.audit.records.append(

            AuditRecord(

                timestamp=datetime.utcnow().isoformat(),

                pair=state.signal.pair,

                direction=state.signal.direction,

                probability=state.decision_snapshot.final_probability,

                decision_score=state.decision_snapshot.decision_score,

                strategy=state.strategy.mode,

                risk_level=state.decision_snapshot.risk_level,

                stake=state.position.m0,

                approved=state.final_decision.approved,

                reason=state.final_decision.reason,

            )

        )

        return state
