#!/bin/bash

echo "======================================================"
echo "TTIP TOS - NEW ENGINES AUDIT"
echo "======================================================"

echo
echo "========== MISSION ENGINE =========="
sed -n '1,320p' tos/engines/mission_engine.py

echo
echo "========== SESSION OBJECTIVE ENGINE =========="
sed -n '1,320p' tos/engines/session_objective_engine.py

echo
echo "========== SESSION FORECAST ENGINE =========="
sed -n '1,320p' tos/engines/session_forecast_engine.py

echo
echo "========== ADAPTIVE POSITION ENGINE =========="
sed -n '1,320p' tos/engines/adaptive_position_engine.py

echo
echo "========== ADAPTIVE RECOVERY ENGINE =========="
sed -n '1,320p' tos/engines/adaptive_recovery_engine.py

echo
echo "========== MODELS =========="
sed -n '1,220p' tos/models/mission_state.py

echo
sed -n '1,220p' tos/models/session_objective.py

echo
sed -n '1,220p' tos/models/session_forecast.py

echo
echo "======================================================"
echo "NEW ENGINES AUDIT COMPLETE"
echo "======================================================"

