from dataclasses import dataclass, field

from tos.models.audit_record import AuditRecord


@dataclass(slots=True)
class AuditLog:

    records: list[AuditRecord] = field(default_factory=list)
