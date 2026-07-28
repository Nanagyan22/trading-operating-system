"""
Email notification via Laravel Resend integration
"""
import os
import json
import asyncio
import aiohttp
from dotenv import load_dotenv

load_dotenv('../.env')
load_dotenv()

LARAVEL_API_URL = os.getenv('APP_URL', 'http://localhost:8000')

async def send_email_via_laravel(user_id: int, title: str, message: str, data: dict = None):
    """
    Send email notification via Laravel API (which uses Resend)
    This is more reliable than direct SMTP from Python
    """
    try:
        payload = {
            'user_id': user_id,
            'title': title,
            'message': message,
            'type': data.get('type', 'info') if data else 'info',
            'data': data or {}
        }
        
        async with aiohttp.ClientSession() as session:
            async with session.post(
                f'{LARAVEL_API_URL}/api/internal/send-email-notification',
                json=payload,
                headers={'X-Internal-Secret': os.getenv('INTERNAL_API_SECRET', 'secret')},
                timeout=aiohttp.ClientTimeout(total=10)
            ) as response:
                if response.status == 200:
                    return {'success': True}
                else:
                    error_text = await response.text()
                    return {'success': False, 'error': f'API error: {error_text}'}
    
    except Exception as e:
        return {'success': False, 'error': str(e)}


# Test
if __name__ == '__main__':
    async def test():
        result = await send_email_via_laravel(
            user_id=1,
            title='Test Email via Resend',
            message='This email was sent via Resend API through Laravel!',
            data={'type': 'success'}
        )
        print(result)
    
    asyncio.run(test())
