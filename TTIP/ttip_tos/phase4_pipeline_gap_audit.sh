#!/bin/bash

echo "======================================================"
echo "TTIP TOS - PIPELINE GAP AUDIT"
echo "======================================================"

echo
echo "========== CURRENT PIPELINE =========="
sed -n '1,260p' tos/services/pipeline.py

echo
echo "========== RUNTIME LOOP =========="
grep -n "state =" tos/simulation/runtime_loop.py

echo
echo "========== SIMULATION RUNNER =========="
grep -n "state =" tos/simulation/simulation_runner.py

echo
echo "========== PIPELINE ENGINES =========="
ls tos/engines

echo
echo "========== UNUSED ENGINES =========="
grep -L "from tos.engines" tos/services/pipeline.py tos/engines/*.py | sed 's|.*/||'

echo
echo "======================================================"
echo "PIPELINE GAP AUDIT COMPLETE"
echo "======================================================"

