#!/bin/bash

echo "======================================================"
echo "TTIP TOS - PRODUCTION INSPECTION AUDIT"
echo "======================================================"

echo
echo "========== ACCOUNT SYNC ENGINE =========="
sed -n '1,320p' tos/engines/account_sync_engine.py

echo
echo "========== PRE TRADE INSPECTION ENGINE =========="
sed -n '1,360p' tos/engines/pre_trade_inspection_engine.py

echo
echo "========== PRODUCTION BROKER ADAPTER =========="
sed -n '1,360p' tos/services/production_broker_adapter.py

echo
echo "========== BROKER ADAPTER =========="
sed -n '1,260p' tos/broker/broker_adapter.py

echo
echo "========== ACCOUNT SYNC MODEL =========="
sed -n '1,260p' tos/models/account_sync.py

echo
echo "========== PRE TRADE INSPECTION MODEL =========="
sed -n '1,260p' tos/models/pre_trade_inspection.py

echo
echo "======================================================"
echo "PRODUCTION INSPECTION AUDIT COMPLETE"
echo "======================================================"

