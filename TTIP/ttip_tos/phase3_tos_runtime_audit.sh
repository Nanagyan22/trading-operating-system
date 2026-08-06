#!/bin/bash

echo "======================================================"
echo "TTIP TOS - RUNTIME LOOP AUDIT"
echo "======================================================"

echo
echo "========== RUNTIME LOOP =========="
sed -n '1,360p' tos/simulation/runtime_loop.py

echo
echo "========== SIMULATION RUNNER =========="
sed -n '1,360p' tos/simulation/simulation_runner.py

echo
echo "========== PRODUCTION BROKER ADAPTER =========="
sed -n '1,320p' tos/services/production_broker_adapter.py

echo
echo "========== BROKER ADAPTER =========="
sed -n '1,260p' tos/broker/broker_adapter.py

echo
echo "========== COCKPIT PUBLISHER =========="
sed -n '1,260p' tos/services/cockpit_publisher.py

echo
echo "======================================================"
echo "RUNTIME AUDIT COMPLETE"
echo "======================================================"

