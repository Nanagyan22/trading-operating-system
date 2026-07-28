import fileinput
import sys

# Find and replace the _send_email method
in_method = False
skip_until_next_method = False

for line in fileinput.input('trading_backend/notification_manager.py', inplace=True):
    if 'async def _send_email' in line:
        in_method = True
        skip_until_next_method = True
        # Insert new implementation
        print('''    async def _send_email(self, user_id: int, title: str, message: str, email: str = None) -> Dict:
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
''')
        continue
    
    if skip_until_next_method:
        if line.strip().startswith('async def ') and 'async def _send_email' not in line:
            skip_until_next_method = False
        else:
            continue
    
    print(line, end='')
