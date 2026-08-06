#!/bin/bash

echo "======================================================"
echo "TTIP TOS - RISK FLOW AUDIT"
echo "======================================================"

python - << 'PYTHON'
from tos.models.account_state import AccountState
from tos.models.runtime_signal import RuntimeSignal
from tos.runtime.trading_state import TradingState
from tos.services.tos import TradingOperatingSystem

tos = TradingOperatingSystem()

state = TradingState(

    account=AccountState(
        balance=400,
        reserved_capital=100,
        recovery_debt=0,
        session_profit=0,
        daily_profit=0,
    ),

    signal=RuntimeSignal(
        pair="EUR/USD",
        direction="BUY",
        duration_seconds=60,
        entry_time="10:00:00",
        session="MORNING",
        live=False,
    ),
)

state = tos.initialize(state)
state = tos.pipeline.run(state)

print("=" * 70)
print("DECISION")
print("=" * 70)
print("Decision Score :", state.decision_snapshot.decision_score)

print()
print("=" * 70)
print("EXECUTION STRATEGY")
print("=" * 70)
print("Mode           :", state.strategy_plan.mode)
print("Risk %         :", state.strategy_plan.final_risk_percent)

print()
print("=" * 70)
print("TRADE ALLOCATION")
print("=" * 70)
print("Risk %         :", state.allocation.final_risk_percent)

print()
print("=" * 70)
print("POSITION")
print("=" * 70)
print("Risk % Used    :", state.position.risk_percent)

tos.close()
PYTHON

echo
echo "======================================================"
echo "END"
echo "======================================================"

