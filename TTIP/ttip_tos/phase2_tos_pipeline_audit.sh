#!/bin/bash

echo "======================================================"
echo "TTIP TOS - PIPELINE EXECUTION AUDIT"
echo "======================================================"

echo
echo "========== FINAL DECISION ENGINE =========="
sed -n '1,320p' tos/engines/final_decision_engine.py

echo
echo "========== OPPORTUNITY ENGINE =========="
sed -n '1,320p' tos/engines/opportunity_engine.py

echo
echo "========== ATTACK ENGINE =========="
sed -n '1,320p' tos/engines/attack_engine.py

echo
echo "========== AUDIT ENGINE =========="
sed -n '1,320p' tos/engines/audit_engine.py

echo
echo "========== TIMELINE ENGINE =========="
sed -n '1,320p' tos/engines/timeline_engine.py

echo
echo "========== BROKER RESULT ENGINE =========="
sed -n '1,320p' tos/engines/broker_result_engine.py

echo
echo "========== PRE TRADE INSPECTION =========="
sed -n '1,320p' tos/engines/pre_trade_inspection_engine.py

echo
echo "========== IMPORT GRAPH =========="
grep -R "FinalDecisionEngine" tos | grep -v __pycache__
grep -R "AttackEngine" tos | grep -v __pycache__
grep -R "OpportunityEngine" tos | grep -v __pycache__
grep -R "TimelineEngine" tos | grep -v __pycache__
grep -R "AuditEngine" tos | grep -v __pycache__
grep -R "BrokerResultEngine" tos | grep -v __pycache__

echo
echo "======================================================"
echo "PIPELINE AUDIT COMPLETE"
echo "======================================================"

