#!/bin/bash

echo "======================================================"
echo "TTIP TOS - PHASE 1 FOUNDATION AUDIT"
echo "======================================================"

echo
echo "========== DIRECTORY =========="
tree tos -L 2

echo
echo "========== MAIN =========="
sed -n '1,220p' main.py

echo
echo "========== TOS SERVICE =========="
sed -n '1,320p' tos/services/tos.py

echo
echo "========== PIPELINE =========="
sed -n '1,320p' tos/services/pipeline.py

echo
echo "========== ANALYTICS GATEWAY =========="
sed -n '1,320p' tos/services/analytics_gateway.py

echo
echo "========== TRADE COMMAND BUILDER =========="
sed -n '1,320p' tos/services/trade_command_builder.py

echo
echo "========== TRADING STATE =========="
sed -n '1,320p' tos/runtime/trading_state.py

echo
echo "========== TRADE COMMAND MODEL =========="
sed -n '1,260p' tos/models/trade_command.py

echo
echo "========== FINAL DECISION MODEL =========="
sed -n '1,260p' tos/models/final_decision.py

echo
echo "========== IMPORT GRAPH =========="
grep -R "AnalyticsGateway" tos | grep -v __pycache__

grep -R "TradeCommandBuilder" tos | grep -v __pycache__

grep -R "TradingState" tos | grep -v __pycache__

echo
echo "======================================================"
echo "FOUNDATION AUDIT COMPLETE"
echo "======================================================"

