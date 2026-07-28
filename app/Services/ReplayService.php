<?php

// app/Services/ReplayService.php

declare(strict_types=1);

namespace App\Services;

use App\Models\ReplaySession;
use App\Repositories\ReplayRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use RuntimeException;

/**
 * ReplayService
 *
 * Owns all business logic for the Replay / Backtesting system.
 *
 * Laravel's role:
 *   1. Persist a replay_sessions record.
 *   2. Publish a start_replay command to the Redis trading.commands channel.
 *   3. Python reads the command, runs the simulation, and writes results back.
 *
 * GUARDRAIL: Laravel NEVER calls brokers or Python directly via HTTP.
 *            It ONLY publishes JSON to Redis.
 */
final class ReplayService
{
    // The channel Python subscribes to for all operational commands
    private const TRADING_COMMANDS_CHANNEL = 'trading.commands';

    public function __construct(
        private readonly ReplayRepository $repository,
    ) {}

    // =========================================================================
    // Session listing
    // =========================================================================

    /**
     * Return all replay sessions for the current user.
     *
     * @return Collection<int, ReplaySession>
     */
    public function getAllSessions(): Collection
    {
        return $this->repository->getAllSessions();
    }

    /**
     * Find a specific session (with trades) — returns null when not found
     * or when the session belongs to another user.
     */
    public function getSessionById(int $id): ?ReplaySession
    {
        return $this->repository->getSessionById($id);
    }

    // =========================================================================
    // Backtest initiation
    // =========================================================================

    /**
     * Create a pending replay session and dispatch it to the Python engine
     * via the Redis trading.commands Pub/Sub channel.
     *
     * @param  array<string, mixed>  $validatedData  Already-validated request data
     * @return ReplaySession  The newly created (status=pending) session
     *
     * @throws RuntimeException When the Redis publish fails
     */
    public function startBacktest(array $validatedData): ReplaySession
    {
        // Step 1 — Persist the session record with status = pending
        $session = $this->repository->createSession($validatedData);

        Log::info('ReplayService: Session created, dispatching to Python.', [
            'session_id'  => $session->id,
            'asset'       => $session->asset,
            'start_date'  => $session->start_date->toDateString(),
            'end_date'    => $session->end_date->toDateString(),
            'strategy_id' => $session->strategy_id,
        ]);

        // Step 2 — Publish the command to the Redis bridge
        // GUARDRAIL: This is the ONLY way Laravel communicates with Python
        $this->publishReplayCommand($session);

        return $session;
    }

    // =========================================================================
    // Statistics helper (used by the show view)
    // =========================================================================

    /**
     * Compute win-rate and summary statistics from a session's loaded trades.
     *
     * @return array{
     *   total: int,
     *   wins: int,
     *   losses: int,
     *   ties: int,
     *   win_rate: float,
     *   total_profit_loss: float,
     *   best_trade: float,
     *   worst_trade: float,
     * }
     */
    public function computeTradeStats(ReplaySession $session): array
    {
        $trades = $session->replayTrades;

        $total   = $trades->count();
        $wins    = $trades->where('status', 'won')->count();
        $losses  = $trades->where('status', 'lost')->count();
        $ties    = $trades->where('status', 'tie')->count();
        $winRate = $total > 0 ? round(($wins / $total) * 100, 2) : 0.0;

        $profitLossValues = $trades->pluck('profit_loss')->map(fn ($v) => (float) $v);

        return [
            'total'             => $total,
            'wins'              => $wins,
            'losses'            => $losses,
            'ties'              => $ties,
            'win_rate'          => $winRate,
            'total_profit_loss' => round($profitLossValues->sum(), 2),
            'best_trade'        => $total > 0 ? round($profitLossValues->max(), 2) : 0.0,
            'worst_trade'       => $total > 0 ? round($profitLossValues->min(), 2) : 0.0,
        ];
    }

    // =========================================================================
    // Private helpers
    // =========================================================================

    /**
     * Build and publish the start_replay JSON command to trading.commands.
     *
     * Redis Payload Format (per spec):
     * {
     *   "command":     "start_replay",
     *   "session_id":  123,
     *   "user_id":     1,
     *   "asset":       "EUR/USD",
     *   "start_date":  "YYYY-MM-DD",
     *   "end_date":    "YYYY-MM-DD",
     *   "strategy_id": 5
     * }
     *
     * @throws RuntimeException
     */
    private function publishReplayCommand(ReplaySession $session): void
    {
        $payload = json_encode([
            'command'     => 'start_replay',
            'session_id'  => $session->id,
            'user_id'     => $session->user_id,
            'asset'       => $session->asset,
            'start_date'  => $session->start_date->toDateString(),
            'end_date'    => $session->end_date->toDateString(),
            'strategy_id' => $session->strategy_id,
            'dispatched_at' => now()->toISOString(),
        ], JSON_THROW_ON_ERROR);

        $recipients = (int) Redis::publish(self::TRADING_COMMANDS_CHANNEL, $payload);

        Log::info('ReplayService: start_replay published to Redis.', [
            'channel'    => self::TRADING_COMMANDS_CHANNEL,
            'session_id' => $session->id,
            'recipients' => $recipients,
            'payload'    => $payload,
        ]);

        if ($recipients === 0) {
            Log::warning(
                'ReplayService: No Redis subscribers received the command. ' .
                'Ensure the Python engine is running.',
                ['session_id' => $session->id]
            );
        }
    }
}
