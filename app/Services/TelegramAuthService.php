<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TelegramSessionStatus;
use App\Models\TelegramChannel;
use App\Models\TelegramSession;
use App\Repositories\TelegramRepository;
use Illuminate\Contracts\Redis\Factory as RedisFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

/**
 * TelegramAuthService — Orchestrates the Telegram connection flow.
 *
 * CRITICAL ARCHITECTURE:
 * This service does NOT connect to Telegram directly.
 * It does NOT use Telegram's Bot API or MTProto protocol.
 * It does NOT import any Telegram SDK.
 *
 * Every method does exactly two things:
 *   1. Write the necessary state to MySQL (via TelegramRepository).
 *   2. Publish a JSON command to Redis 'trading.commands'.
 *
 * The Python Telethon service (running 24/7 on the VPS) subscribes to
 * 'trading.commands', executes the actual Telegram API call via MTProto,
 * and writes the result back to MySQL (session_string, status, channels, etc.).
 *
 * Laravel then reads the updated MySQL state to render the next UI step.
 *
 * COMMAND PAYLOADS (published to 'trading.commands'):
 *
 * Step 1 — Request code:
 * {
 *   "action": "telegram_request_code",
 *   "user_id": 1,
 *   "session_id": 5,
 *   "phone_number": "+447911123456",
 *   "issued_at": "2024-01-17T10:00:00Z"
 * }
 *
 * Step 2 — Submit code:
 * {
 *   "action": "telegram_submit_code",
 *   "user_id": 1,
 *   "session_id": 5,
 *   "auth_code": "12345",
 *   "issued_at": "2024-01-17T10:01:00Z"
 * }
 *
 * Disconnect:
 * {
 *   "action": "telegram_disconnect",
 *   "user_id": 1,
 *   "session_id": 5,
 *   "issued_at": "2024-01-17T10:05:00Z"
 * }
 *
 * @package App\Services
 */
final class TelegramAuthService
{
    /**
     * Redis channel the Python service subscribes to.
     */
    private const TRADING_COMMANDS_CHANNEL = 'trading.commands';

    public function __construct(
        private readonly TelegramRepository $repository,
        private readonly RedisFactory       $redis,
    ) {}

    // =========================================================================
    // Public API
    // =========================================================================

    /**
     * Step 1 — Request an authentication code from Telegram.
     *
     * What this method does:
     *   1. Validates/normalizes the phone number (done upstream in FormRequest).
     *   2. Creates/resets a TelegramSession record in MySQL (status: pending).
     *   3. Publishes 'telegram_request_code' command to Redis.
     *
     * What happens next (in Python):
     *   - Python receives the command from Redis.
     *   - Python calls Telethon send_code_request(phone_number).
     *   - Telegram sends an OTP to the user's Telegram app.
     *   - Python updates the session status to 'waiting_for_code' in MySQL.
     *
     * @param  string  $phoneNumber  Validated E.164 phone number from FormRequest.
     * @return TelegramSession       The freshly created pending session.
     * @throws \RuntimeException     If Redis publish fails.
     */
    public function requestAuthCode(string $phoneNumber): TelegramSession
    {
        // Step A: Create or reset the DB session record
        $session = $this->repository->createOrResetSession($phoneNumber);

        // Step B: Publish command to Redis for Python to execute
        $this->publishCommand('telegram_request_code', $session, [
            'phone_number' => $phoneNumber,
            // SECURITY NOTE: phone_number is sent to Python via Redis here.
            // Redis MUST be secured with requirepass + bind to localhost or TLS.
            // Python needs the plaintext number to call Telethon API.
        ]);

        Log::info('TelegramAuthService: Code requested, command published.', [
            'session_id' => $session->id,
            'user_id'    => $session->user_id,
            // Never log phone_number
        ]);

        return $session;
    }

    /**
     * Step 2 — Submit the OTP code the user received in their Telegram app.
     *
     * What this method does:
     *   1. Retrieves the existing session (ownership enforced by repository).
     *   2. Publishes 'telegram_submit_code' command to Redis.
     *
     * What happens next (in Python):
     *   - Python receives the code and calls Telethon sign_in(phone, code).
     *   - If successful: Python writes session_string, telegram_user_id,
     *     telegram_first_name, telegram_username, status = 'connected',
     *     connected_at, and the list of channels to MySQL.
     *   - If failed: Python writes status = 'error', last_error to MySQL.
     *
     * @param  string  $authCode  The numeric OTP from the user's Telegram app.
     * @return TelegramSession    The current session (still pending until Python confirms).
     * @throws \RuntimeException  If no session exists or Redis publish fails.
     */
    public function submitAuthCode(string $authCode): TelegramSession
    {
        $session = $this->repository->getSessionOrFail();

        if (!$session->isAwaitingCode() && !$session->status->isError()) {
            throw new \RuntimeException(
                'No pending authentication code. Please request a new code first.'
            );
        }

        $this->publishCommand('telegram_submit_code', $session, [
            'auth_code' => $authCode,
            // SECURITY NOTE: The OTP is short-lived (60s TTL in Telegram).
            // Sent to Python via Redis — Redis must be secured.
        ]);

        Log::info('TelegramAuthService: Auth code submitted, command published.', [
            'session_id' => $session->id,
            'user_id'    => $session->user_id,
            // Never log auth_code
        ]);

        return $session;
    }

    /**
     * Disconnect the user's Telegram session.
     *
     * What this method does:
     *   1. Soft-deletes the session in MySQL (audit trail preserved).
     *   2. Publishes 'telegram_disconnect' command to Redis.
     *
     * What happens next (in Python):
     *   - Python logs out the Telethon session (invalidates the session string).
     *   - Python stops monitoring all channels for this user.
     *
     * @return bool
     * @throws \RuntimeException  If no session exists.
     */
    public function disconnect(): bool
    {
        $session = $this->repository->getSessionOrFail();
        $sessionId = $session->id;
        $userId    = $session->user_id;

        // Step A: Soft-delete the session in MySQL
        $this->repository->disconnectSession();

        // Step B: Notify Python to clean up the Telethon session
        // We use session data from before soft-delete since we still need the ID
        $this->publishRawCommand([
            'action'     => 'telegram_disconnect',
            'user_id'    => $userId,
            'session_id' => $sessionId,
            'issued_at'  => now()->toISOString(),
        ]);

        Log::info('TelegramAuthService: Session disconnected, command published.', [
            'session_id' => $sessionId,
            'user_id'    => $userId,
        ]);

        return true;
    }

    // =========================================================================
    // Channel Management
    // =========================================================================

    /**
     * Get the current Telegram session for the authenticated user.
     */
    public function getSession(): ?TelegramSession
    {
        return $this->repository->getSession();
    }

    /**
     * Get all channels for the authenticated user.
     *
     * @return Collection<int, TelegramChannel>
     */
    public function getChannels(): Collection
    {
        return $this->repository->getChannels();
    }

    /**
     * Toggle a channel's is_active status.
     * Publishes a command to Redis so Python updates its subscription list.
     *
     * @param  int  $channelId
     * @return TelegramChannel
     */
    public function toggleChannel(int $channelId): TelegramChannel
    {
        $channel = $this->repository->toggleChannel($channelId);
        $session = $this->repository->getSessionOrFail();

        // Notify Python to update its channel subscription list
        $this->publishRawCommand([
            'action'      => 'telegram_update_channels',
            'user_id'     => $session->user_id,
            'session_id'  => $session->id,
            'channel_id'  => $channel->channel_id,
            'is_active'   => $channel->is_active,
            'issued_at'   => now()->toISOString(),
        ]);

        return $channel;
    }

    /**
     * Update the strategy assigned to a channel.
     *
     * @param  int          $channelId
     * @param  string|null  $strategyIdentifier
     * @return TelegramChannel
     */
    public function updateChannelStrategy(
        int     $channelId,
        ?string $strategyIdentifier
    ): TelegramChannel {
        return $this->repository->updateChannelStrategy($channelId, $strategyIdentifier);
    }

    // =========================================================================
    // Private Helpers — Redis Publishing
    // =========================================================================

    /**
     * Build and publish a structured command to the Redis trading.commands channel.
     *
     * @param  string           $action   The Python action identifier.
     * @param  TelegramSession  $session  The session context.
     * @param  array<string, mixed>  $extra  Additional payload fields.
     */
    private function publishCommand(
        string          $action,
        TelegramSession $session,
        array           $extra = []
    ): void {
        $payload = array_merge([
            'action'     => $action,
            'user_id'    => $session->user_id,
            'session_id' => $session->id,
            'issued_at'  => now()->toISOString(),
        ], $extra);

        $this->publishRawCommand($payload);
    }

    /**
     * Serialize and publish a raw payload array to Redis.
     *
     * @param  array<string, mixed>  $payload
     * @throws \RuntimeException     If publish fails.
     */
    private function publishRawCommand(array $payload): void
    {
        try {
            $json = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

            $this->redis
                ->connection()
                ->publish(self::TRADING_COMMANDS_CHANNEL, $json);

        } catch (\Throwable $e) {
            Log::error('TelegramAuthService: Failed to publish command to Redis.', [
                'action' => $payload['action'] ?? 'unknown',
                'error'  => $e->getMessage(),
                // Never log the full payload (may contain sensitive fields)
            ]);

            throw new \RuntimeException(
                'Failed to communicate with the automation service. '
                . 'Please try again in a moment.',
                previous: $e
            );
        }
    }
}
