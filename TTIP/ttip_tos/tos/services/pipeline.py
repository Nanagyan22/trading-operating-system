from tos.engines.account_engine import AccountEngine
from tos.engines.capital_protection_engine import CapitalProtectionEngine
from tos.engines.carry_forward_engine import CarryForwardEngine
from tos.engines.dynamic_martingale_engine import DynamicMartingaleEngine
from tos.engines.execution_strategy_engine import ExecutionStrategyEngine
from tos.engines.multiplier_engine import MultiplierEngine
from tos.engines.position_engine import PositionEngine
from tos.engines.recovery_allocation_engine import RecoveryAllocationEngine
from tos.engines.recovery_debt_engine import RecoveryDebtEngine
from tos.engines.recovery_plan_engine import RecoveryPlanEngine
from tos.engines.reserve_engine import ReserveEngine
from tos.engines.session_budget_engine import SessionBudgetEngine
from tos.engines.session_planning_engine import SessionPlanningEngine
from tos.engines.session_progress_engine import SessionProgressEngine
from tos.engines.strategy_engine import StrategyEngine
from tos.engines.timeline_engine import TimelineEngine
from tos.engines.trade_allocation_engine import TradeAllocationEngine
from tos.engines.trade_consumption_engine import TradeConsumptionEngine
from tos.engines.trade_eligibility_engine import TradeEligibilityEngine
from tos.engines.worst_case_capital_engine import WorstCaseCapitalEngine


class Pipeline:

    def __init__(self):

        self.account = AccountEngine()
        self.reserve = ReserveEngine()
        self.session = SessionPlanningEngine()
        self.recovery = RecoveryDebtEngine()
        self.recovery_plan = RecoveryPlanEngine()
        self.carry = CarryForwardEngine()
        self.strategy = StrategyEngine()
        self.execution = ExecutionStrategyEngine()
        self.multiplier = MultiplierEngine()
        self.capital = CapitalProtectionEngine()
        self.budget = SessionBudgetEngine()
        self.progress = SessionProgressEngine()
        self.allocation = TradeAllocationEngine()
        self.position = PositionEngine()
        self.martingale = DynamicMartingaleEngine()
        self.timeline = TimelineEngine()
        self.worst_case = WorstCaseCapitalEngine()
        self.consumption = TradeConsumptionEngine()
        self.eligibility = TradeEligibilityEngine()

    def run(
        self,
        state,
    ):

        state = self.account.run(state)
        state = self.reserve.run(state)
        state = self.session.run(state)
        state = self.recovery.run(state)
        state = self.recovery_plan.run(state)
        state = self.carry.run(state)
        state = self.strategy.run(state)
        state = self.execution.run(state)
        state = self.multiplier.run(state)
        state = self.capital.run(state)
        state = self.budget.run(state)
        state = self.progress.run(state)
        state = self.allocation.run(state)
        state = self.position.run(state)
        state = self.martingale.run(state)

        #
        # Build the execution timeline only once.
        # During martingale progression we reuse and advance it.
        #
        if (
            state.timeline is None
            or not state.timeline.events
        ):
            state = self.timeline.schedule(state)

        state = self.worst_case.run(state)
        state = self.consumption.run(state)

        state.eligibility = self.eligibility.run(state)

        return state
