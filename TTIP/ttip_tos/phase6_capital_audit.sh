#!/bin/bash

echo "======================================================"
echo "TTIP TOS - CAPITAL & POSITION AUDIT"
echo "======================================================"

echo
echo "========== TRADE ALLOCATION ENGINE =========="
sed -n '1,320p' tos/engines/trade_allocation_engine.py

echo
echo "========== POSITION ENGINE =========="
sed -n '1,320p' tos/engines/position_engine.py

echo
echo "========== DYNAMIC MARTINGALE ENGINE =========="
sed -n '1,320p' tos/engines/dynamic_martingale_engine.py

echo
echo "========== CAPITAL PROTECTION ENGINE =========="
sed -n '1,320p' tos/engines/capital_protection_engine.py

echo
echo "========== WORST CASE CAPITAL ENGINE =========="
sed -n '1,320p' tos/engines/worst_case_capital_engine.py

echo
echo "========== POSITION MODEL =========="
sed -n '1,260p' tos/models/position_plan.py

echo
echo "========== CAPITAL MODEL =========="
sed -n '1,260p' tos/models/capital_protection.py

echo
echo "========== WORST CASE MODEL =========="
sed -n '1,260p' tos/models/worst_case_capital.py

echo
echo "======================================================"
echo "CAPITAL AUDIT COMPLETE"
echo "======================================================"

