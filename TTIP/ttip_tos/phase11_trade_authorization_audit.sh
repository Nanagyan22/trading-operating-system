#!/bin/bash

echo "======================================================"
echo "TTIP TOS - TRADE AUTHORIZATION AUDIT"
echo "======================================================"

echo
echo "========== TRADE COMMAND BUILDER =========="
sed -n '1,260p' tos/services/trade_command_builder.py

echo
echo "========== FINAL DECISION ENGINE =========="
sed -n '1,260p' tos/engines/final_decision_engine.py

echo
echo "========== TRADE SELECTOR =========="
sed -n '1,260p' tos/simulation/trade_selector.py

echo
echo "========== SIMULATED INSPECTION =========="
sed -n '1,260p' tos/simulation/simulated_inspection.py

echo
echo "========== BROKER SIMULATOR =========="
sed -n '1,260p' tos/simulation/broker_simulator.py

echo
echo "========== BROKER RESULT MODEL =========="
sed -n '1,220p' tos/models/broker_result.py

echo
echo "======================================================"
echo "TRADE AUTHORIZATION AUDIT COMPLETE"
echo "======================================================"

