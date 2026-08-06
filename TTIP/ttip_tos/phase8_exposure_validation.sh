#!/bin/bash

echo "======================================================"
echo "TTIP TOS - EXPOSURE VALIDATION"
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

print("=" * 60)
print("POSITION")
print("=" * 60)
print("M0 :", state.position.m0)
print("M1 :", state.position.m1)
print("M2 :", state.position.m2)
print("M3 :", state.position.m3)
print("Exposure :", state.position.total_exposure)

print()

print("=" * 60)
print("MARTINGALE")
print("=" * 60)
print("M0 :", state.martingale.m0)
print("M1 :", state.martingale.m1)
print("M2 :", state.martingale.m2)
print("M3 :", state.martingale.m3)
print("Exposure :", state.martingale.total_exposure)

tos.close()
PYTHON

echo
echo "======================================================"
echo "END"
echo "======================================================"

