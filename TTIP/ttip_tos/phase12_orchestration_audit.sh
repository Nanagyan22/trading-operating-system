#!/bin/bash

echo "======================================================"
echo "TTIP TOS - ORCHESTRATION AUDIT"
echo "======================================================"

echo
echo "========== MAIN =========="
grep -R "TradeCommandBuilder().build" -n .

echo
echo "========== FINAL DECISION =========="
grep -R "FinalDecisionEngine()" -n .

echo
echo "========== PIPELINE.RUN =========="
grep -R "pipeline.run" -n .

echo
echo "========== EXECUTE =========="
grep -R ".execute(" -n tos | grep Broker

echo
echo "========== PRODUCTION BROKER =========="
grep -R "ProductionBrokerAdapter" -n .

echo
echo "======================================================"
echo "ORCHESTRATION AUDIT COMPLETE"
echo "======================================================"

