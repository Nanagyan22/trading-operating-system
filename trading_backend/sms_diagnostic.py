"""
Complete SMS Diagnostic Tool
"""
import asyncio
import os
from dotenv import load_dotenv
from notification_manager import get_notification_manager

load_dotenv('../.env')
load_dotenv()

async def full_diagnostic():
    print("\n" + "="*70)
    print("SMS DELIVERY DIAGNOSTIC")
    print("="*70 + "\n")
    
    nm = await get_notification_manager()
    
    # Test 1: Check API credentials
    print("1️⃣ API Configuration:")
    print(f"   API Key: {os.getenv('TXTCONNECT_API_KEY')[:10]}...{os.getenv('TXTCONNECT_API_KEY')[-4:]}")
    print(f"   Sender ID: {os.getenv('TXTCONNECT_SENDER')}")
    print(f"   API URL: {os.getenv('TXTCONNECT_URL')}\n")
    
    # Test 2: Send to multiple numbers (if carrier blocking)
    test_numbers = [
        "+233554319534",  # Your number (MTN Ghana?)
        "+233244000000",  # Test with different carrier format
    ]
    
    print("2️⃣ Testing SMS delivery to your number...\n")
    
    for i, number in enumerate(test_numbers[:1], 1):  # Just test yours first
        print(f"   Test {i}: Sending to {number}...")
        
        result = await nm.sms_client.send_sms(
            recipient=number,
            message=f"TOS Test #{i} - {asyncio.get_event_loop().time():.0f}"
        )
        
        print(f"   Status: {'✅ API Success' if result['success'] else '❌ API Failed'}")
        
        if result['success']:
            print(f"   Message ID: {result['response'].get('messageId')}")
            print(f"   API Response: {result['response'].get('msg')}")
        else:
            print(f"   Error: {result.get('error')}")
        
        print()
        await asyncio.sleep(2)
    
    # Test 3: Check TxtConnect account balance
    print("3️⃣ Checking TxtConnect Account Status...\n")
    print("   Please manually verify:")
    print("   1. Login to https://txtconnect.net/dashboard")
    print("   2. Check your SMS credit balance")
    print("   3. Check 'Sent Messages' log for our test messages")
    print("   4. Verify sender ID 'TOS' is approved\n")
    
    # Test 4: Network carrier check
    print("4️⃣ Possible Issues:\n")
    issues = [
        "❓ TxtConnect account has zero credits",
        "❓ Sender ID 'TOS' not approved yet (pending approval)",
        "❓ Your phone number is in DND (Do Not Disturb) mode",
        "❓ Your carrier (MTN/Vodafone) is blocking shortcode SMS",
        "❓ Number format issue (try without +233, use 0554319534)",
        "❓ Ghana regulatory SMS filtering",
        "❓ Phone is off or no signal",
    ]
    
    for issue in issues:
        print(f"   {issue}")
    
    print("\n" + "="*70)
    print("RECOMMENDED ACTIONS")
    print("="*70 + "\n")
    
    print("1. Check TxtConnect Dashboard:")
    print("   https://txtconnect.net/dashboard")
    print("   - Verify SMS credits > 0")
    print("   - Check 'Sent Messages' tab")
    print("   - Look for Message ID: S1785250998_IpQX\n")
    
    print("2. Test Alternative Number Format:")
    print("   Run: python3 trading_backend/test_number_formats.py\n")
    
    print("3. Contact TxtConnect Support:")
    print("   Email: support@txtconnect.net")
    print("   Ask: 'Why is Message ID S1785250998_IpQX not delivered?'\n")
    
    await nm.cleanup()

asyncio.run(full_diagnostic())
