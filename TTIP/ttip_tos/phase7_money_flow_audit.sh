#!/bin/bash

echo "======================================================"
echo "TTIP TOS - MONEY FLOW AUDIT"
echo "======================================================"

echo
echo "========== POSITION REFERENCES =========="
grep -R "state.position" tos | grep -v __pycache__

echo
echo "========== MARTINGALE REFERENCES =========="
grep -R "state.martingale" tos | grep -v __pycache__

echo
echo "========== TOTAL EXPOSURE REFERENCES =========="
grep -R "total_exposure" tos | grep -v __pycache__

echo
echo "========== RISK PERCENT REFERENCES =========="
grep -R "final_risk_percent" tos | grep -v __pycache__

echo
echo "======================================================"
echo "MONEY FLOW AUDIT COMPLETE"
echo "======================================================"

