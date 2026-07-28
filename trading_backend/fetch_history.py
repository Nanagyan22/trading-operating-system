import asyncio
import os
from telethon import TelegramClient
from dotenv import load_dotenv
from db_manager import get_session, init_db
from sqlalchemy import text
from telegram_scraper import SignalParser

load_dotenv()

async def main():
    print("🗄️ Initializing DB...")
    await init_db()

    print("📱 Connecting to Telegram...")
    client = TelegramClient(
        os.getenv("TELEGRAM_SESSION_NAME", "trading_scraper"),
        int(os.getenv("TELEGRAM_API_ID")),
        os.getenv("TELEGRAM_API_HASH")
    )
    await client.start(phone=os.getenv("TELEGRAM_PHONE"))

    parser = SignalParser()
    target_telegram_id = "-1003965484518"

    async with get_session() as session:
        # 1. Look up the Laravel user_telegram_channel ID and user_id
        res = await session.execute(
            text("SELECT id, user_id FROM user_telegram_channels WHERE channel_id = :cid LIMIT 1"),
            {"cid": target_telegram_id}
        )
        row = res.fetchone()
        if not row:
            print("❌ ERROR: Could not find user_telegram_channels record for Lorenzo VIP.")
            return

        db_channel_id = row[0]
        user_id = row[1]

        print(f"📥 Fetching last 10 messages from Lorenzo VIP ({target_telegram_id})...")

        async for message in client.iter_messages(int(target_telegram_id), limit=100):
            raw_text = message.text or message.message or ""
            if not raw_text.strip():
                continue

            print(f"\n--- Message ID: {message.id} ---")

            # 2. Insert into raw_signals (The Audit Log)
            raw_res = await session.execute(
                text("""
                    INSERT IGNORE INTO raw_signals
                    (user_id, channel_id, telegram_message_id, raw_text, source_type, was_parsed, received_at, created_at, updated_at)
                    VALUES (:uid, :cid, :tmid, :txt, 'telegram', 0, NOW(), NOW(), NOW())
                """),
                {
                    "uid": user_id,
                    "cid": db_channel_id,
                    "tmid": str(message.id),
                    "txt": raw_text
                }
            )

            if raw_res.rowcount == 0:
                print("Duplicate message, skipping.")
                continue

            raw_id = raw_res.lastrowid

            # 3. Parse it!
            metadata = {"channel_id": target_telegram_id, "channel_name": "lorenzo_vip", "message_id": message.id}
            signal = parser.parse(raw_text, metadata)

            # 4. If valid, update raw_signals and insert into parsed_signals
            if signal.is_valid:
                await session.execute(
                    text("UPDATE raw_signals SET was_parsed = 1 WHERE id = :rid"),
                    {"rid": raw_id}
                )

                await session.execute(
                    text("""
                        INSERT INTO parsed_signals
                        (user_id, raw_signal_id, strategy_identifier, asset, direction, duration_seconds, confidence_score, status, signal_issued_at, created_at, updated_at)
                        VALUES (:uid, :rid, 'lorenzo_vip', :ast, :dir, :dur, :conf, 'pending', NOW(), NOW(), NOW())
                    """),
                    {
                        "uid": user_id,
                        "rid": raw_id,
                        "ast": signal.asset,
                        "dir": signal.direction,
                        "dur": signal.duration_seconds,
                        "conf": signal.confidence_score
                    }
                )
                print(f"✅ Parsed successfully! {signal.asset} {signal.direction}")
            else:
                print("ℹ️ General update (not a trade signal).")

        await session.commit()

    print("\n✅ Done! Refresh your Laravel Dashboard!")

if __name__ == "__main__":
    asyncio.run(main())
