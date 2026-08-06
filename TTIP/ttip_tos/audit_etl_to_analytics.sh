#!/bin/bash

echo "========================================================"
echo "TTIP ETL -> ANALYTICS CONTRACT AUDIT"
echo "========================================================"

echo
echo "===== ETL DATABASE CONFIG ====="
grep -R "DATABASE" config.py storage database . 2>/dev/null || true

echo
echo "===== ANALYTICS SQLITE REFERENCES ====="
grep -R "history.db" ../ttip_analytics 2>/dev/null || true

grep -R "ttip.db" ../ttip_analytics 2>/dev/null || true

echo
echo "===== ANALYTICS SQLITE CONNECTION ====="
grep -R "sqlite3.connect" ../ttip_analytics 2>/dev/null || true

echo
echo "===== ANALYTICS REPOSITORIES ====="
find ../ttip_analytics -name "*repository*.py"

echo
echo "===== TRADE HISTORY REFERENCES ====="
grep -R "TradeHistory" ../ttip_analytics 2>/dev/null || true

grep -R "trade_history" ../ttip_analytics 2>/dev/null || true

echo
echo "===== SIGNAL REFERENCES ====="
grep -R "signals" ../ttip_analytics 2>/dev/null || true

echo
echo "===== SESSION REFERENCES ====="
grep -R "sessions" ../ttip_analytics 2>/dev/null || true

echo
echo "===== REPORT REFERENCES ====="
grep -R "report_trades" ../ttip_analytics 2>/dev/null || true

echo
echo "===== TRADE MODEL ====="
find ../ttip_analytics -name "trade.py"

echo
echo "===== TRADE HISTORY MODEL ====="
find ../ttip_analytics -name "trade_history.py"

