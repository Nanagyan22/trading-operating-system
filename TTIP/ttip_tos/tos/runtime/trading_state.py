from dataclasses import dataclass
from typing import Any

from tos.models.account_state import AccountState
from tos.models.account_sync import AccountSync
from tos.models.audit_log import AuditLog
from tos.models.capital_protection import CapitalProtection
from tos.models.carry_forward_plan import CarryForwardPlan
from tos.models.execution_strategy import ExecutionStrategy
from tos.models.execution_session import ExecutionSession
from tos.models.final_decision import FinalDecision
from tos.models.martingale_plan import MartingalePlan
from tos.models.opportunity_plan import OpportunityPlan
from tos.models.position_plan import PositionPlan
from tos.models.pre_trade_inspection import PreTradeInspection
from tos.models.recovery_allocation import RecoveryAllocation
from tos.models.recovery_plan import RecoveryPlan
from tos.models.recovery_state import RecoveryState
from tos.models.runtime_signal import RuntimeSignal
from tos.models.session_budget import SessionBudget
from tos.models.session_forecast import SessionForecast
from tos.models.session_objective import SessionObjective
from tos.models.session_plan import SessionPlan
from tos.models.session_progress import SessionProgress
from tos.models.session_settlement import SessionSettlement
from tos.models.strategy_state import StrategyState
from tos.models.timeline import Timeline
from tos.models.trade_allocation import TradeAllocation
from tos.models.trade_consumption import TradeConsumption
from tos.models.trade_eligibility import TradeEligibility
from tos.models.worst_case_capital import WorstCaseCapital
from tos.models.runtime_account import RuntimeAccount
from tos.models.broker_result import BrokerResult


@dataclass(slots=True)
class TradingState:

    account: AccountState

    runtime_account: RuntimeAccount | None = None

    signal: RuntimeSignal | None = None

    strategy: StrategyState | None = None

    strategy_plan: ExecutionStrategy | None = None

    final_decision: FinalDecision | None = None

    broker_result: BrokerResult | None = None

    execution_session: ExecutionSession | None = None

    martingale: MartingalePlan | None = None

    worst_case: WorstCaseCapital | None = None

    timeline: Timeline | None = None

    audit: AuditLog | None = None

    session_plan: SessionPlan | None = None

    session_budget: SessionBudget | None = None

    session_forecast: SessionForecast | None = None

    session_objective: SessionObjective | None = None

    session_settlement: SessionSettlement | None = None

    progress: SessionProgress | None = None

    recovery: RecoveryState | None = None

    recovery_plan: RecoveryPlan | None = None

    recovery_allocation: RecoveryAllocation | None = None

    carry_forward: CarryForwardPlan | None = None

    allocation: TradeAllocation | None = None

    trade_consumption: TradeConsumption | None = None

    capital: CapitalProtection | None = None

    inspection: PreTradeInspection | None = None

    account_sync: AccountSync | None = None

    position: PositionPlan | None = None

    eligibility: TradeEligibility | None = None

    analytics_snapshot: Any | None = None

    decision_snapshot: Any | None = None

    available_balance: float = 0.0

    reserved_balance: float = 0.0
