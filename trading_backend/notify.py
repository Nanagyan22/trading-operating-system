"""
Simple notification helper for trading backend
Usage: from notify import notify
"""
import asyncio
from notification_manager import get_notification_manager

# Global notification manager
_nm = None

async def _get_nm():
    global _nm
    if _nm is None:
        _nm = await get_notification_manager()
    return _nm

def notify(event_type: str, user_id: int, **data):
    """
    Synchronous wrapper for notifications
    
    Usage:
        notify('trade_executed', user_id=1, pair='EUR/USD', direction='CALL', stake=10.0)
        notify('trade_completed', user_id=1, pair='EUR/USD', outcome='win', pnl=8.2)
        notify('signal_received', user_id=1, pair='GBP/USD', direction='PUT', confidence=0.85)
    """
    async def _notify():
        nm = await _get_nm()
        
        if event_type == 'trade_executed':
            await nm.notify_trade_executed(user_id, data)
        elif event_type == 'trade_completed':
            await nm.notify_trade_completed(user_id, data)
        elif event_type == 'signal_received':
            await nm.notify_signal_received(user_id, data)
        elif event_type == 'goal_reached':
            await nm.notify_goal_reached(user_id, data)
        else:
            await nm.send_notification(
                user_id=user_id,
                title=data.get('title', event_type),
                message=data.get('message', ''),
                notification_type=data.get('type', 'info'),
                priority=data.get('priority', 'normal')
            )
    
    # Run in event loop
    try:
        loop = asyncio.get_event_loop()
        if loop.is_running():
            # If already in async context, create task
            asyncio.create_task(_notify())
        else:
            # If synchronous context, run directly
            asyncio.run(_notify())
    except RuntimeError:
        # Create new event loop if none exists
        loop = asyncio.new_event_loop()
        asyncio.set_event_loop(loop)
        loop.run_until_complete(_notify())


# Async version for async code
async def notify_async(event_type: str, user_id: int, **data):
    """
    Async notification helper
    
    Usage:
        await notify_async('trade_executed', user_id=1, pair='EUR/USD', ...)
    """
    nm = await _get_nm()
    
    if event_type == 'trade_executed':
        await nm.notify_trade_executed(user_id, data)
    elif event_type == 'trade_completed':
        await nm.notify_trade_completed(user_id, data)
    elif event_type == 'signal_received':
        await nm.notify_signal_received(user_id, data)
    else:
        await nm.send_notification(
            user_id=user_id,
            title=data.get('title', event_type),
            message=data.get('message', ''),
            notification_type=data.get('type', 'info'),
            priority=data.get('priority', 'normal')
        )
