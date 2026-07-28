<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\SignalStatus;
use App\Enums\TradeDirection;
use App\Models\ParsedSignal;
use App\Repositories\SignalRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Redis\Factory as RedisFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * SignalService — Orchestrates signal creation, dispatch, and lifecycle management.
 *
 * CRITICAL ARCHITECTURE:
 * When a manual signal is created or an existing signal is dispatched,
 * this service:
 *   1. Writes/updates the parsed_signals row in MySQL.
 *   2. Publishes a JSON command to Redis 'trading.commands'.
 *
 * The Python service subscribes to 'trading.commands', reads the signal
 * from MySQL by ID, and pushes it to the Playwright trade execution queue.
 *
 * Redis payload for new manual signal:
 * {
 *   "action": "new_manual_signal",
 *   "signal_id": 123,
 *   "user_id": 1,
 *   "asset": "EURUSD",
 *   "direction": "buy",
 *   "duration_seconds": 300,
 *   "broker_identifier": "pocket_option",
 *   "issued_at": "2024-01-18T10:00:00Z"
 * }
 *
 * @package App\Services
 */
final class SignalService
{
    private const TRADING_COMMANDS_CHANNEL = 'trading.commands';

    public function __construct(
        private readonly SignalRepository $repository,
        private readonly RedisFactory     $redis,
    ) {}

    // =========================================================================
    // Read Operations
    // =========================================================================

    /**
     * Get a paginated signal feed for the authenticated user.
     *
     * @param  array<string, mixed>  $filters
     * @param  int                   $perPage
     * @return LengthAwarePaginator<ParsedSignal>
     */
    public function getFeed(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        return $this->repository->getPaginatedFeed($filters, $perPage);
    }

    /**
     * Get the most recent signals for the dashboard widget.
     *
     * @param  int  $limit
     * @return Collection<int, ParsedSignal>
     */
    public function getRecentSignals(int $limit = 20): Collection
    {
        return $this->repository->getRecentForUser($limit);
    }

    /**
     * Get status counts for the dashboard stats row.
     *
     * @return array<string, int>
     */
    public function getStatusCounts(): array
    {
        return $this->repository->getStatusCountsForUser();
    }

    /**
     * Get a single signal (ownership enforced by repository).
     */
    public function getSignal(int $id): ParsedSignal
    {
        return $this->repository->findForUser($id);
    }

    // =========================================================================
    // Manual Signal Creation
    // =========================================================================

    /**
     * Create a manual trading signal and publish it to Redis for Python execution.
     *
     * FLOW:
     * 1. Build the signal data from validated form input.
     * 2. Insert a ParsedSignal row into MySQL (status: PENDING).
     * 3. Publish {"action": "new_manual_signal", "signal_id": N} to Redis.
     * 4. Update the ParsedSignal status to QUEUED.
     *
     * @param  array<string, mixed>  $validated  Data from StoreManualSignalRequest.
     * @return ParsedSignal
     * @throws \RuntimeException  If Redis publish fails.
     */
    public function createManualSignal(array $validated): ParsedSignal
    {
        // Step 1: Build signal data
        $data = $this->buildManualSignalData($validated);

        // Step 2: Insert into MySQL
        $signal = $this->repository->createParsedSignal($data);

        // Step 3: Publish to Redis
        $this->publishManualSignalCommand($signal);

        // Step 4: Mark as QUEUED
        $signal = $this->repository->markAsQueued($signal->id);

        Log::info('SignalService: Manual signal created and queued.', [
            'signal_id' => $signal->id,
            'user_id'   => $signal->user_id,
            'asset'     => $signal->asset,
            'direction' => $signal->direction->value,
        ]);

        return $signal;
    }

    // =========================================================================
    // Signal Lifecycle Management
    // =========================================================================

    /**
     * Queue an existing pending signal for execution.
     * Used when a user manually triggers execution of a pending signal.
     *
     * @param  int  $id
     * @return ParsedSignal
     * @throws \RuntimeException  If signal is not in PENDING state.
     */
    public function queueSignal(int $id): ParsedSignal
    {
        $signal = $this->repository->findForUser($id);

        if (!$signal->status->isActionable()) {
            throw new \RuntimeException(
                "Signal #{$id} cannot be queued — current status: {$signal->status->label()}."
            );
        }

        if ($signal->isExpired()) {
            $this->repository->updateSignalStatus($id, SignalStatus::EXPIRED);
            throw new \RuntimeException(
                "Signal #{$id} has expired and cannot be executed."
            );
        }

        $this->publishManualSignalCommand($signal);
        $signal = $this->repository->markAsQueued($id);

        return $signal;
    }

    /**
     * Mark a signal as ignored by the user.
     *
     * @param  int     $id
     * @param  string  $reason
     * @return ParsedSignal
     */
    public function ignoreSignal(int $id, string $reason = 'User dismissed'): ParsedSignal
    {
        $signal = $this->repository->findForUser($id);

        if ($signal->status->isTerminal()) {
            throw new \RuntimeException(
                "Signal #{$id} is already in a terminal state ({$signal->status->label()}) and cannot be ignored."
            );
        }

        return $this->repository->ignoreSignal($id, $reason);
    }

    // =========================================================================
    // Private Helpers
    // =========================================================================

      /**
     * Build the data array for a manual ParsedSignal.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function buildManualSignalData(array $validated): array
    {
        $durationSeconds = (int) $validated['duration_seconds'];

        return [
            'raw_signal_id'       => null,
            'strategy_identifier' => $validated['strategy_identifier'] ?? 'manual',
            'asset'               => strtoupper($validated['asset']),
            'direction'           => strtolower($validated['direction']),
            'duration_seconds'    => $durationSeconds,
            'entry_price'         => isset($validated['entry_price'])
                                        ? (float) $validated['entry_price']
                                        : null,
            'suggested_stake'     => isset($validated['suggested_stake'])
                                        ? (float) $validated['suggested_stake']
                                        : null,
            'confidence_score'    => isset($validated['confidence_score'])
                                        ? (float) $validated['confidence_score']
                                        : 0.65,
            'status'              => SignalStatus::PENDING->value,
            'notes'               => $validated['notes'] ?? null,
            'broker_identifier'   => $validated['broker_identifier'] ?? null,
            'signal_issued_at'    => now(),
            'scheduled_at'        => $validated['scheduled_at'] ?? null, // <-- ADDED
            'expires_at'          => now()->addSeconds($durationSeconds),
        ];
    }

    /**
     * Publish a command to Redis so Python picks up this signal for execution.
     *
     * @param  ParsedSignal  $signal
     * @throws \RuntimeException  If Redis publish fails.
     */
    private function publishManualSignalCommand(ParsedSignal $signal): void
    {
        try {
            $payload = json_encode([
                'action'              => 'new_manual_signal',
                'signal_id'           => $signal->id,
                'user_id'             => $signal->user_id,
                'asset'               => $signal->asset,
                'direction'           => $signal->direction->value,
                'duration_seconds'    => $signal->duration_seconds,
                'entry_price'         => $signal->entry_price,
                'suggested_stake'     => $signal->suggested_stake,
                'confidence_score'    => $signal->confidence_score,
                'broker_identifier'   => $signal->broker_identifier,
                'strategy_identifier' => $signal->strategy_identifier,
                'issued_at'           => $signal->signal_issued_at->toISOString(),
                'scheduled_at'        => $signal->scheduled_at?->toISOString(), // <-- PASSED TO PYTHON
                'expires_at'          => $signal->expires_at?->toISOString(),
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

            $receivers = $this->redis
                ->connection()
                ->publish(self::TRADING_COMMANDS_CHANNEL, $payload);

            Log::info('SignalService: Signal published to Redis.', [
                'signal_id' => $signal->id,
                'receivers' => $receivers,
                'channel'   => self::TRADING_COMMANDS_CHANNEL,
            ]);

        } catch (\Throwable $e) {
            Log::error('SignalService: Failed to publish signal to Redis.', [
                'signal_id' => $signal->id,
                'error'     => $e->getMessage(),
            ]);

            throw new \RuntimeException(
                'Failed to queue signal for execution. '
                . 'The signal has been saved and can be retried.',
                previous: $e
            );
        }
    }
}
