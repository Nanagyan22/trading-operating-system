"""
Unified Notification Manager - PRODUCTION READY
Handles SMS, Email, Web Push, and Database notifications
"""
import os
import json
import logging
from datetime import datetime
from typing import Dict, List, Optional, Any
from dotenv import load_dotenv
import asyncio
import aiohttp
import redis.asyncio as redis

# Load environment - FIX: Load parent .env first
load_dotenv('.env')
load_dotenv('trading_backend/.env')

# Setup logging
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s - %(name)s - %(levelname)s - %(message)s'
)
logger = logging.getLogger(__name__)


class TxtConnectSMS:
    """TxtConnect SMS API Handler"""
    
    def __init__(self):
        self.api_key = os.getenv('TXTCONNECT_API_KEY')
        self.sender_id = os.getenv('TXTCONNECT_SENDER', 'TOS')
        self.api_url = os.getenv('TXTCONNECT_URL', 'https://api.txtconnect.net/dev/api/sms/send')
        self.enabled = os.getenv('TXTCONNECT_ENABLED', 'true').lower() == 'true'
        
        if not self.api_key:
            logger.warning("⚠️ TXTCONNECT_API_KEY not set - SMS disabled")
            self.enabled = False
    
    async def send_sms(self, recipient: str, message: str) -> Dict[str, Any]:
        """Send SMS via TxtConnect API"""
        if not self.enabled:
            return {'success': False, 'error': 'SMS disabled in config'}
        
        recipient = recipient.strip().replace(' ', '')
        if not recipient.startswith('+'):
            recipient = f'+233{recipient.lstrip("0")}'
        
        message = message[:160]
        
        is_unicode = False
        try:
            message.encode('ascii')
        except UnicodeEncodeError:
            is_unicode = True
        
        try:
            headers = {
                'Content-Type': 'application/json',
                'Authorization': f'Bearer {self.api_key}'
            }
            
            payload = {
                'to': recipient,
                'from': self.sender_id,
                'sms': message,
                'unicode': is_unicode
            }
            
            logger.info(f"📤 Sending SMS to {recipient[:8]}***")
            
            async with aiohttp.ClientSession() as session:
                async with session.post(
                    self.api_url,
                    json=payload,
                    headers=headers,
                    timeout=aiohttp.ClientTimeout(total=10)
                ) as response:
                    response_text = await response.text()
                    
                    try:
                        response_data = json.loads(response_text)
                    except:
                        response_data = {'raw': response_text}
                    
                    if response.status == 200:
                        logger.info(f"✅ SMS sent successfully")
                        return {
                            'success': True,
                            'response': response_data,
                            'recipient': recipient
                        }
                    else:
                        logger.error(f"❌ SMS API error ({response.status}): {response_data}")
                        return {
                            'success': False,
                            'error': f"API returned {response.status}",
                            'response': response_data
                        }
        
        except Exception as e:
            logger.error(f"❌ SMS error: {e}")
            return {'success': False, 'error': str(e)}


class NotificationManager:
    """Centralized notification dispatcher"""
    
    def __init__(self):
        self.sms_client = TxtConnectSMS()
        self.redis_url = os.getenv('REDIS_URL', 'redis://127.0.0.1:6379/0')
        self.redis_client = None
        
        # Email config
        self.email_host = os.getenv('MAIL_HOST')
        self.email_port = int(os.getenv('MAIL_PORT', 587))
        self.email_username = os.getenv('MAIL_USERNAME')
        self.email_password = os.getenv('MAIL_PASSWORD')
        self.email_from = os.getenv('MAIL_FROM_ADDRESS')
        self.email_enabled = self.email_host and self.email_username
    
    async def initialize(self):
        """Initialize async connections"""
        try:
            self.redis_client = await redis.from_url(
                self.redis_url, 
                decode_responses=True,
                socket_connect_timeout=5
            )
            await self.redis_client.ping()
            logger.info("✅ Notification Manager initialized")
        except Exception as e:
            logger.error(f"⚠️ Redis failed: {e}")
            self.redis_client = None
    
    async def cleanup(self):
        """Cleanup connections"""
        if self.redis_client:
            try:
                await self.redis_client.aclose()
            except:
                pass
    
    async def send_notification(
        self,
        user_id: int,
        title: str,
        message: str,
        notification_type: str = 'info',
        channels: List[str] = None,
        data: Dict = None,
        phone: str = None,
        email: str = None,
        priority: str = 'normal'
    ) -> Dict[str, Any]:
        """Send notification via multiple channels"""
        if channels is None:
            if priority == 'high':
                channels = ['database', 'web', 'sms']
            else:
                channels = ['database', 'web']
        
        results = {}
        tasks = []
        task_names = []
        
        if 'sms' in channels:
            tasks.append(self._send_sms(user_id, message, phone))
            task_names.append('sms')
        
        if 'email' in channels:
            tasks.append(self._send_email(user_id, title, message, email))
            task_names.append('email')
        
        if 'web' in channels:
            tasks.append(self._send_web_notification(user_id, title, message, notification_type, data))
            task_names.append('web')
        
        if 'database' in channels:
            tasks.append(self._save_to_database(user_id, title, message, notification_type, data))
            task_names.append('database')
        
        if tasks:
            results_list = await asyncio.gather(*tasks, return_exceptions=True)
            for name, result in zip(task_names, results_list):
                if isinstance(result, Exception):
                    results[name] = {'success': False, 'error': str(result)}
                else:
                    results[name] = result
        
        logger.info(f"📨 Notification sent to user {user_id}")
        
        return {
            'channels': results,
            'timestamp': datetime.utcnow().isoformat(),
            'user_id': user_id
        }
    
    async def _send_sms(self, user_id: int, message: str, phone: str = None) -> Dict:
        """Send SMS"""
        try:
            if not phone:
                phone = await self._get_user_phone(user_id)
            
            if not phone:
                return {'success': False, 'error': 'No phone'}
            
            return await self.sms_client.send_sms(phone, message)
        except Exception as e:
            return {'success': False, 'error': str(e)}
    
    async def _send_email(self, user_id: int, title: str, message: str, email: str = None) -> Dict:
        """Send Email via Laravel Resend API"""
        try:
            if not email:
                email = await self._get_user_email(user_id)
            
            # Send via Laravel internal API (which uses Resend)
            payload = {
                'user_id': user_id,
                'title': title,
                'message': message,
                'type': 'info',
                'data': {}
            }
            
            async with aiohttp.ClientSession() as session:
                async with session.post(
                    f"{os.getenv('APP_URL', 'http://localhost:8000')}/api/internal/send-email-notification",
                    json=payload,
                    headers={'X-Internal-Secret': os.getenv('INTERNAL_API_SECRET', 'secret')},
                    timeout=aiohttp.ClientTimeout(total=10)
                ) as response:
                    if response.status == 200:
                        logger.info(f"✅ Email sent via Resend to {email}")
                        return {'success': True}
                    else:
                        error = await response.text()
                        logger.error(f"❌ Email API error: {error}")
                        return {'success': False, 'error': error}
        
        except Exception as e:
            logger.error(f"❌ Email failed: {e}")
            return {'success': False, 'error': str(e)}

    async def _send_web_notification(
        self, user_id: int, title: str, message: str, 
        notification_type: str, data: Dict = None
    ) -> Dict:
        """Send web notification"""
        if not self.redis_client:
            return {'success': False, 'error': 'Redis not connected'}
        
        try:
            notification = {
                'id': f"notif_{int(datetime.utcnow().timestamp() * 1000)}",
                'user_id': user_id,
                'title': title,
                'message': message,
                'type': notification_type,
                'data': data or {},
                'timestamp': datetime.utcnow().isoformat(),
                'read': False
            }
            
            channel = f"user:{user_id}:notifications"
            await self.redis_client.publish(channel, json.dumps(notification))
            
            list_key = f"user:{user_id}:notifications:list"
            await self.redis_client.lpush(list_key, json.dumps(notification))
            await self.redis_client.ltrim(list_key, 0, 99)
            
            return {'success': True}
        except Exception as e:
            return {'success': False, 'error': str(e)}
    
    async def _save_to_database(
        self, user_id: int, title: str, message: str,
        notification_type: str, data: Dict = None
    ) -> Dict:
        """Queue for database"""
        if not self.redis_client:
            return {'success': False, 'error': 'Redis not connected'}
        
        try:
            payload = {
                'user_id': user_id,
                'title': title,
                'message': message,
                'type': notification_type,
                'data': json.dumps(data) if data else None,
                'created_at': datetime.utcnow().isoformat()
            }
            
            await self.redis_client.lpush('laravel:notifications:queue', json.dumps(payload))
            return {'success': True}
        except Exception as e:
            return {'success': False, 'error': str(e)}
    
    async def _get_user_phone(self, user_id: int) -> Optional[str]:
        """Get user phone from cache"""
        if not self.redis_client:
            return None
        try:
            return await self.redis_client.get(f"user:{user_id}:phone")
        except:
            return None
    
    async def _get_user_email(self, user_id: int) -> Optional[str]:
        """Get user email from cache"""
        if not self.redis_client:
            return None
        try:
            return await self.redis_client.get(f"user:{user_id}:email")
        except:
            return None
    
    # Convenience methods
    async def notify_trade_executed(self, user_id: int, trade_data: Dict):
        pair = trade_data.get('pair', 'UNKNOWN')
        direction = trade_data.get('direction', '').upper()
        stake = trade_data.get('stake', 0)
        
        return await self.send_notification(
            user_id=user_id,
            title="Trade Executed",
            message=f"Trade: {pair} {direction} ${stake:.2f}",
            notification_type='trade',
            channels=['database', 'web', 'sms'],
            data=trade_data,
            priority='high'
        )
    
    async def notify_trade_completed(self, user_id: int, trade_data: Dict):
        outcome = trade_data.get('outcome', 'unknown')
        pair = trade_data.get('pair', 'UNKNOWN')
        pnl = trade_data.get('pnl', 0)
        
        result = "WIN" if outcome == 'win' else "LOSS" if outcome == 'loss' else "TIE"
        
        return await self.send_notification(
            user_id=user_id,
            title=f"Trade {result}",
            message=f"{pair}: {result} ${pnl:+.2f}",
            notification_type='success' if pnl > 0 else 'warning',
            channels=['database', 'web', 'sms'],
            data=trade_data,
            priority='high'
        )
    
    async def notify_signal_received(self, user_id: int, signal_data: Dict):
        pair = signal_data.get('pair', 'UNKNOWN')
        direction = signal_data.get('direction', '').upper()
        confidence = signal_data.get('confidence', 0)
        
        return await self.send_notification(
            user_id=user_id,
            title="New Signal",
            message=f"{pair} {direction} ({confidence:.0%})",
            notification_type='signal',
            channels=['database', 'web'],
            data=signal_data,
            priority='normal'
        )
    
    async def notify_system_alert(self, user_id: int, alert_title: str, alert_message: str):
        """System health alert"""
        return await self.send_notification(
            user_id=user_id,
            title=alert_title,
            message=alert_message,
            notification_type='error',
            channels=['database', 'web', 'sms', 'email'],
            priority='high'
        )


# Singleton
_notification_manager = None

async def get_notification_manager() -> NotificationManager:
    global _notification_manager
    if _notification_manager is None:
        _notification_manager = NotificationManager()
        await _notification_manager.initialize()
    return _notification_manager


# Testing
async def test_txtconnect_sms():
    print("\n🧪 Testing TxtConnect SMS...\n")
    nm = await get_notification_manager()
    
    result = await nm.sms_client.send_sms(
        recipient="+233554319534",
        message="TOS Trading System is LIVE!"
    )
    
    print(f"\n📱 Result: {json.dumps(result, indent=2)}\n")
    
    if result['success']:
        print("✅ SUCCESS! Check your phone.")
    else:
        print(f"❌ FAILED: {result.get('error')}")
    
    await nm.cleanup()


async def test_all_notifications():
    print("\n🧪 Testing All Channels...\n")
    nm = await get_notification_manager()
    
    if nm.redis_client:
        await nm.redis_client.set('user:1:phone', '+233554319534')
        print("✅ Phone number set\n")
    
    print("1️⃣ Trade Executed...")
    r1 = await nm.notify_trade_executed(
        user_id=1,
        trade_data={'pair': 'EUR/USD', 'direction': 'CALL', 'stake': 10.50}
    )
    print(f"   SMS: {'✅' if r1['channels'].get('sms', {}).get('success') else '❌'}")
    print(f"   Web: {'✅' if r1['channels'].get('web', {}).get('success') else '❌'}")
    print(f"   DB:  {'✅' if r1['channels'].get('database', {}).get('success') else '❌'}")
    
    await asyncio.sleep(2)
    
    print("\n2️⃣ Trade Completed...")
    r2 = await nm.notify_trade_completed(
        user_id=1,
        trade_data={'pair': 'EUR/USD', 'outcome': 'win', 'pnl': 8.61}
    )
    print(f"   SMS: {'✅' if r2['channels'].get('sms', {}).get('success') else '❌'}")
    print(f"   Web: {'✅' if r2['channels'].get('web', {}).get('success') else '❌'}")
    print(f"   DB:  {'✅' if r2['channels'].get('database', {}).get('success') else '❌'}")
    
    print("\n✅ Tests complete! Check your phone for 2 SMS.\n")
    
    await nm.cleanup()


if __name__ == '__main__':
    import sys
    if len(sys.argv) > 1 and sys.argv[1] == '--test-sms':
        asyncio.run(test_txtconnect_sms())
    else:
        asyncio.run(test_all_notifications())
