<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\TelegramSessionStatus;
use App\Models\TelegramChannel;
use App\Models\TelegramSession;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * TelegramRepository — The ONLY layer that queries telegram_sessions
 * and user_telegram_channels tables.
 *
 * DATA ISOLATION ENFORCEMENT:
 * Every method applies where('user_id', $this->userId()) BEFORE executing
 * any query. No exceptions. No raw SQL. Eloquent only.
 *
 * WRITE OPERATIONS:
 * Laravel only writes: phone_number, status = pending, code_requested_at.
 * Python writes: session_string, telegram_user_id, telegram_username,
 *                telegram_first_name, connected_at, channels list, etc.
 *
 * @package App\Repositories
 */
final class TelegramRepository
{
    /**
     * Resolve the authenticated user's ID.
     *
     * @throws \RuntimeException  If called outside an authenticated context.
     */
    private function userId(): int
    {
        $id = Auth::id();

        if ($id === null) {
            throw new \RuntimeException(
                'TelegramRepository: Cannot resolve user ID. No authenticated user.'
            );
        }

        return $id;
    }

    // =========================================================================
    // Session — Read Operations
    // =========================================================================

    /**
     * Retrieve the authenticated user's current Telegram session.
     * Returns null if no session exists yet.
     */
    public function getSession(): ?TelegramSession
    {
        return TelegramSession::where('user_id', $this->userId())
            ->with('channels')
            ->first();
    }

    /**
     * Retrieve the session or throw ModelNotFoundException.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function getSessionOrFail(): TelegramSession
    {
        return TelegramSession::where('user_id', $this->userId())
            ->with('channels')
            ->firstOrFail();
    }

    /**
     * Check whether the authenticated user has an existing Telegram session.
     */
    public function hasSession(): bool
    {
        return TelegramSession::where('user_id', $this->userId())->exists();
    }

    /**
     * Check whether the user has a connected (active) Telegram session.
     */
    public function isConnected(): bool
    {
        return TelegramSession::where('user_id', $this->userId())
            ->where('status', TelegramSessionStatus::CONNECTED->value)
            ->exists();
    }

    // =========================================================================
    // Session — Write Operations
    // =========================================================================

    /**
     * Create a new pending session or reset an existing one to pending.
     *
     * Called by TelegramAuthService::requestAuthCode() BEFORE publishing
     * the Redis command. Sets up the DB record so Python has a row to update.
     *
     * ATOMIC: Wrapped in a transaction.
     * If a session already exists (from a previous attempt), it is reset.
     *
     * @param  string  $phoneNumber  Plain-text phone number — encrypted by Model cast on save.
     * @return TelegramSession
     */
    public function createOrResetSession(string $phoneNumber): TelegramSession
    {
        return DB::transaction(function () use ($phoneNumber): TelegramSession {
            // Soft-delete any existing session first (preserves audit trail)
            TelegramSession::where('user_id', $this->userId())->delete();

            $session = TelegramSession::create([
                'user_id'            => $this->userId(),
                'phone_number'       => $phoneNumber, // encrypted:string cast encrypts this
                'status'             => TelegramSessionStatus::PENDING->value,
                'code_requested_at'  => now(),
                'session_string'     => null,
                'last_error'         => null,
                'telegram_user_id'   => null,
                'telegram_username'  => null,
                'telegram_first_name'=> null,
                'connected_at'       => null,
            ]);

            Log::info('TelegramRepository: Session created/reset.', [
                'session_id' => $session->id,
                'user_id'    => $this->userId(),
                // Never log phone_number
            ]);

            return $session;
        });
    }

    /**
     * Update the session status.
     * Used by Laravel to optimistically set status before Python confirms.
     * ENFORCES: Session must belong to authenticated user.
     *
     * @param  TelegramSessionStatus  $status
     * @param  string|null            $errorMessage
     * @return TelegramSession
     */
    public function updateSessionStatus(
        TelegramSessionStatus $status,
        ?string               $errorMessage = null
    ): TelegramSession {
        $session = $this->getSessionOrFail();

        $session->update([
            'status'     => $status->value,
            'last_error' => $errorMessage,
        ]);

        return $session->fresh();
    }

    /**
     * Disconnect (soft-delete) the user's Telegram session.
     * ENFORCES: Session must belong to authenticated user.
     *
     * @return bool
     */
    public function disconnectSession(): bool
    {
        $deleted = TelegramSession::where('user_id', $this->userId())->delete();

        Log::info('TelegramRepository: Session disconnected.', [
            'user_id' => $this->userId(),
        ]);

        return (bool) $deleted;
    }

    // =========================================================================
    // Channels — Read Operations
    // =========================================================================

    /**
     * Retrieve all Telegram channels for the authenticated user.
     *
     * @return Collection<int, TelegramChannel>
     */
    public function getChannels(): Collection
    {
        return TelegramChannel::where('user_id', $this->userId())
            ->orderByDesc('is_active')
            ->orderBy('channel_title')
            ->get();
    }

    /**
     * Retrieve all ACTIVE channels for the authenticated user.
     * Used by the Python service bridge to determine what to monitor.
     *
     * @return Collection<int, TelegramChannel>
     */
    public function getActiveChannels(): Collection
    {
        return TelegramChannel::where('user_id', $this->userId())
            ->where('is_active', true)
            ->get();
    }

    /**
     * Find a specific channel by ID.
     * ENFORCES: Channel must belong to authenticated user.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function findChannel(int $id): TelegramChannel
    {
        return TelegramChannel::where('user_id', $this->userId())
            ->where('id', $id)
            ->firstOrFail();
    }

    // =========================================================================
    // Channels — Write Operations
    // =========================================================================

    /**
     * Toggle the is_active status of a channel.
     * ENFORCES: Channel must belong to authenticated user.
     *
     * @param  int  $channelId
     * @return TelegramChannel
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function toggleChannel(int $channelId): TelegramChannel
    {
        $channel = $this->findChannel($channelId);

        $channel->update(['is_active' => !$channel->is_active]);

        Log::info('TelegramRepository: Channel toggled.', [
            'channel_id' => $channel->id,
            'user_id'    => $this->userId(),
            'is_active'  => $channel->is_active,
        ]);

        return $channel->fresh();
    }

    /**
     * Update the strategy assigned to a channel.
     * ENFORCES: Channel must belong to authenticated user.
     *
     * @param  int          $channelId
     * @param  string|null  $strategyIdentifier
     * @return TelegramChannel
     */
    public function updateChannelStrategy(
        int     $channelId,
        ?string $strategyIdentifier
    ): TelegramChannel {
        $channel = $this->findChannel($channelId);

        $channel->update(['strategy_identifier' => $strategyIdentifier]);

        return $channel->fresh();
    }
}
