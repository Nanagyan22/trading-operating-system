#!/bin/bash

echo "======================================================"
echo "TTIP TOS - DECISION CHAIN AUDIT"
echo "======================================================"

echo
echo "========== TRADE ELIGIBILITY =========="
sed -n '1,320p' tos/engines/trade_eligibility_engine.py

echo
echo "========== EXECUTION STRATEGY =========="
sed -n '1,320p' tos/engines/execution_strategy_engine.py

echo
echo "========== STRATEGY ENGINE =========="
sed -n '1,320p' tos/engines/strategy_engine.py

echo
echo "========== SESSION PLANNING =========="
sed -n '1,320p' tos/engines/session_planning_engine.py

echo
echo "========== SESSION BUDGET =========="
sed -n '1,320p' tos/engines/session_budget_engine.py

echo
echo "========== RECOVERY PLAN =========="
sed -n '1,320p' tos/engines/recovery_plan_engine.py

echo
echo "========== RESERVE ENGINE =========="
sed -n '1,320p' tos/engines/reserve_engine.py

echo
echo "======================================================"
echo "DECISION CHAIN AUDIT COMPLETE"
echo "======================================================"

