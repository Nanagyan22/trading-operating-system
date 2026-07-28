<?php

declare(strict_types=1);

namespace App\Services\Strategies;

use App\DTOs\SignalDTO;
use Illuminate\Contracts\Redis\Factory as RedisFactory;
use Illuminate\Support\Facades\Log;

/**
 * SignalDispatchService — Publishes SignalDTOs to Redis 'trading.commands'.
 *
 * This is the bridge between PHP (Laravel) and Python (Playwright).
 *
 * FLOW:
 * SignalDispatchService::dispatch(SignalDTO)
 *   → Redis PUBLISH 'trading.commands' <json_payload>
 *     → Python Playwright subscriber picks up the message
 *       → Physically executes the trade on the broker website
 *
 * The Python service expects the exact JSON structure from SignalDTO::toRedisPayload().
 * Never change the key names in toRedisPayload() without updating the Python consumer.
 *
 * @package App\Services\Strategies
 */
final class SignalDispatchService
{
    /**
     * Redis Pub/Sub channel for trading commands.
     * Python subscribes to this channel.
     */
    private const TRADING_COMMANDS_CHANNEL = 'trading.commands';

    /**
     * Redis key for storing recent dispatch log (for the dashboard).
     * Stored as a Redis List, capped at 100 entries.
     */
    private const DISPATCH_LOG_KEY = 'dispatch_log:%d';

    /**
     * Maximum entries in the dispatch log per user.
     */
    private const DISPATCH_LOG_MAX = 100;

    public function __construct(
        private readonly RedisFactory $redis,
    ) {}

    /**
     * Dispatch a single SignalDTO to the Python Playwright service via Redis Pub/Sub.
     *
     * @param  SignalDTO  $signal
     * @return bool  True if published successfully.
     */
    public function dispatch(SignalDTO $signal): bool
    {
        if ($signal->isExpired()) {
            Log::warning('SignalDispatchService: Attempted to dispatch expired signal.', [
                'signal_id' => $signal->signalId,
                'user_id'   => $signal->userId,
                'expired_at'=> $signal->expiresAt->toISOString(),
            ]);

            return false;
        }

        try {
            $payload = $signal->toJson();

            // PUBLISH to Redis Pub/Sub — Python Playwright service listens here
            $receivers = $this->redis
                ->connection()
                ->publish(self::TRADING_COMMANDS_CHANNEL, $payload);

            // Log to the per-user dispatch log for dashboard visibility
            $this->appendToDispatchLog($signal);

            Log::info('SignalDispatchService: Signal dispatched.', [
                'signal_id'  => $signal->signalId,
                'user_id'    => $signal->userId,
                'asset'      => $signal->asset,
                'direction'  => $signal->direction->value,
                'broker_id'  => $signal->brokerId,
                'receivers'  => $receivers,
            ]);

            return true;

        } catch (\Throwable $e) {
            Log::error('SignalDispatchService: Failed to dispatch signal.', [
                'signal_id' => $signal->signalId,
                'user_id'   => $signal->userId,
                'error'     => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Dispatch a collection of SignalDTOs.
     *
     * @param  iterable<SignalDTO>  $signals
     * @return array{dispatched: int, failed: int, skipped: int}
     */
    public function dispatchMany(iterable $signals): array
    {
        $stats = ['dispatched' => 0, 'failed' => 0, 'skipped' => 0];

        foreach ($signals as $signal) {
            if ($signal->isExpired()) {
                $stats['skipped']++;
                continue;
            }

            $this->dispatch($signal) ? $stats['dispatched']++ : $stats['failed']++;
        }

        return $stats;
    }

    /**
     * Store a compact record of the dispatched signal in the per-user Redis log.
     * Dashboard reads this to show "Recent Signals" without a DB query.
     */
    private function appendToDispatchLog(SignalDTO $signal): void
    {
        $key = sprintf(self::DISPATCH_LOG_KEY, $signal->userId);
        $connection = $this->redis->connection();

        $logEntry = json_encode([
            'signal_id'   => $signal->signalId,
            'asset'       => $signal->asset,
            'direction'   => $signal->direction->value,
            'duration'    => $signal->durationSeconds,
            'strength'    => $signal->strength->value,
            'source'      => $signal->source->value,
            'dispatched_at' => now()->toISOString(),
        ], JSON_THROW_ON_ERROR);

        $connection->lpush($key, [$logEntry]);
        $connection->ltrim($key, 0, self::DISPATCH_LOG_MAX - 1);
    }
}
