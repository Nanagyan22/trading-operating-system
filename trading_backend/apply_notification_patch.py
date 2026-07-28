#!/usr/bin/env python3
"""
Automatic notification integration for broker_executor.py
"""
import re
import shutil
from datetime import datetime

# Backup original file
backup_file = f'trading_backend/broker_executor.py.backup.{datetime.now().strftime("%Y%m%d_%H%M%S")}'
shutil.copy('trading_backend/broker_executor.py', backup_file)
print(f"✅ Backup created: {backup_file}")

# Read file
with open('trading_backend/broker_executor.py', 'r') as f:
    lines = f.readlines()

# Check if already patched
if any('from notification_manager import' in line for line in lines):
    print("⚠️ Already patched! Skipping.")
    exit(0)

# Modifications
new_lines = []
patched = False

for i, line in enumerate(lines):
    new_lines.append(line)
    
    # 1. Add import after db_manager import (line ~27)
    if 'from db_manager import get_trade_by_id, update_trade_status' in line and not patched:
        new_lines.append('\nfrom notification_manager import get_notification_manager\n')
        new_lines.append('\n# Global notification manager\n')
        new_lines.append('_notification_manager = None\n')
        new_lines.append('\nasync def get_nm():\n')
        new_lines.append('    """Get notification manager singleton"""\n')
        new_lines.append('    global _notification_manager\n')
        new_lines.append('    if _notification_manager is None:\n')
        new_lines.append('        _notification_manager = await get_notification_manager()\n')
        new_lines.append('    return _notification_manager\n\n')
        print("✅ Added import and helper function")
        patched = True
    
    # 2. Notify after trade execution starts
    if 'await update_trade_status(trade_id, "executing")' in line:
        new_lines.append('\n    # Notify trade opened\n')
        new_lines.append('    try:\n')
        new_lines.append('        nm = await get_nm()\n')
        new_lines.append('        await nm.notify_trade_executed(\n')
        new_lines.append('            user_id=trade.user_id,\n')
        new_lines.append('            trade_data={\n')
        new_lines.append('                "trade_id": trade_id,\n')
        new_lines.append('                "pair": asset,\n')
        new_lines.append('                "direction": direction,\n')
        new_lines.append('                "stake": stake_amount,\n')
        new_lines.append('                "duration": duration_seconds\n')
        new_lines.append('            }\n')
        new_lines.append('        )\n')
        new_lines.append('    except Exception as e:\n')
        new_lines.append('        logger.warning(f"📱 Notification failed: {e}")\n')
        print("✅ Added trade execution notification")
    
    # 3. Notify after trade outcome
    if 'await update_trade_status(trade_id=trade_id, status=status, profit_loss=pl)' in line:
        new_lines.append('\n    # Notify trade completed\n')
        new_lines.append('    try:\n')
        new_lines.append('        nm = await get_nm()\n')
        new_lines.append('        await nm.notify_trade_completed(\n')
        new_lines.append('            user_id=trade.user_id,\n')
        new_lines.append('            trade_data={\n')
        new_lines.append('                "trade_id": trade_id,\n')
        new_lines.append('                "pair": trade.pair,\n')
        new_lines.append('                "outcome": status,\n')
        new_lines.append('                "pnl": float(pl) if pl else 0.0\n')
        new_lines.append('            }\n')
        new_lines.append('        )\n')
        new_lines.append('    except Exception as e:\n')
        new_lines.append('        logger.warning(f"📱 Notification failed: {e}")\n')
        print("✅ Added trade completion notification")

# Write patched file
with open('trading_backend/broker_executor.py', 'w') as f:
    f.writelines(new_lines)

print("\n✅ Notifications successfully integrated into broker_executor.py!")
print("\n📋 Summary:")
print("   - Import added")
print("   - Trade execution notifications added")
print("   - Trade completion notifications added")
print(f"\n💾 Backup available at: {backup_file}")
print("\n🚀 Next time a trade executes, you'll receive SMS notifications!")
