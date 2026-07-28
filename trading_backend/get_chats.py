import asyncio
from telethon import TelegramClient
from dotenv import load_dotenv
import os

# Force load the .env file from the current folder
load_dotenv()

async def main():
    api_id = os.getenv("TELEGRAM_API_ID")
    api_hash = os.getenv("TELEGRAM_API_HASH")
    phone = os.getenv("TELEGRAM_PHONE")

    print(f"API ID loaded: '{api_id}'")
    print(f"API HASH loaded: '{api_hash}'")
    print(f"PHONE loaded: '{phone}'")

    if not api_id or not api_hash:
        print("❌ ERROR: Missing keys!")
        return

    client = TelegramClient("trading_scraper", int(api_id), api_hash)

    print("\n⏳ Connecting to Telegram...")
    await client.start(phone=phone)

    print("\n✅ CONNECTED! --- YOUR TELEGRAM GROUPS ---")
    async for dialog in client.iter_dialogs():
        if dialog.is_group or dialog.is_channel:
            print(f"ID: {dialog.id} | Name: {dialog.name}")

if __name__ == "__main__":
    asyncio.run(main())
