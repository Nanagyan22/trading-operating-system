"""
Integration guide: Add notifications to existing trading backend
"""
import asyncio
from notification_manager import get_notification_manager

# Example: Add to broker_executor.py after trade execution
async def example_trade_execution_with_notification():
    # Your existing trade execution code
    trade_result = {
        'user_id': 1,
        'pair': 'EUR/USD',
        'direction': 'CALL',
        'stake': 10.0,
        'outcome': 'win',
        'pnl': 8.2
    }
    
    # Add notification
    nm = await get_notification_manager()
    
    # When trade is opened
    await nm.notify_trade_executed(
        user_id=trade_result['user_id'],
        trade_data={
            'pair': trade_result['pair'],
            'direction': trade_result['direction'],
            'stake': trade_result['stake']
        }
    )
    
    # When trade is closed
    await nm.notify_trade_completed(
        user_id=trade_result['user_id'],
        trade_data={
            'pair': trade_result['pair'],
            'outcome': trade_result['outcome'],
            'pnl': trade_result['pnl']
        }
    )
    
    await nm.cleanup()

if __name__ == '__main__':
    asyncio.run(example_trade_execution_with_notification())
