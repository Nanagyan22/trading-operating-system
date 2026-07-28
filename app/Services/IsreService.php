<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AiRecommendation;
use App\Models\TradingGoal;
use App\Models\MoneyManagementSetting;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use InvalidArgumentException;
use RuntimeException;

final class IsreService
{
    private const TRADING_COMMANDS_CHANNEL = 'trading.commands';

    // =========================================================================
    // Goal Management
    // =========================================================================

    public function getActiveGoal(): ?array
    {
        $goal = TradingGoal::where('user_id', Auth::id())
            ->where('status', 'active')
            ->latest()
            ->first();

        if ($goal === null) {
            return null;
        }

        $avgDailyPnl = $this->averageDailyPnl();
        $currentBalance = $goal->current_balance;
        $remaining = (float) $goal->target_amount - $currentBalance;

        $etaDays = null;
        if ($avgDailyPnl > 0 && $remaining > 0) {
            $etaDays = (int) ceil($remaining / $avgDailyPnl);
        }

        return [
            'goal' => $goal,
            'current_balance' => round((float) $currentBalance, 2),
            'progress_pct' => $goal->progress_percentage,
            'remaining' => round(max($remaining, 0), 2),
            'avg_daily_pnl' => round($avgDailyPnl, 2),
            'eta_days' => $etaDays,
        ];
    }

    public function createGoal(array $validated): TradingGoal
    {
        TradingGoal::where('user_id', Auth::id())
            ->where('status', 'active')
            ->update(['status' => 'abandoned']);

        $startingBalance = (float) DB::table('trading_accounts')
            ->where('user_id', Auth::id())
            ->sum('balance');

        return TradingGoal::create([
            'user_id' => Auth::id(),
            'target_amount' => $validated['target_amount'],
            'target_date' => $validated['target_date'] ?? null,
            'starting_balance' => $startingBalance,
            'status' => 'active',
        ]);
    }

    // =========================================================================
    // Recommendation Management
    // =========================================================================

    public function getLatestStakeRecommendation(): ?AiRecommendation
    {
        return AiRecommendation::where('user_id', Auth::id())
            ->where('recommendation_type', 'stake_adjust')
            ->where('is_applied', false)
            ->latest()
            ->first();
    }

    public function getActiveAiInsights()
    {
        return AiRecommendation::where('user_id', Auth::id())
            ->where('recommendation_type', '!=', 'stake_adjust')
            ->where('is_applied', false)
            ->where('is_active', true)
            ->latest()
            ->get();
    }

    public function getHistory(int $perPage = 10): LengthAwarePaginator
    {
        return AiRecommendation::where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function acceptRecommendation(int $id): AiRecommendation
    {
        $recommendation = AiRecommendation::where('user_id', Auth::id())
            ->where('id', $id)
            ->first();

        if ($recommendation === null) {
            throw new InvalidArgumentException("Recommendation [{$id}] not found.");
        }

        if ($recommendation->is_applied) {
            return $recommendation;
        }

        // Extract JSON payload mapped by the ML Engine
        $payload = $recommendation->metadata['action_payload'] ?? null;

        // If Python requested a stake update, apply it to the user's Money Management Settings
        if ($payload && isset($payload['command']) && $payload['command'] === 'update_base_stake') {
            $newStake = (float) $payload['new_stake'];

            MoneyManagementSetting::where('user_id', Auth::id())
                ->update(['base_stake_amount' => $newStake]);

            // Notify Python engine
            $this->publishStakeUpdate($recommendation, $newStake);

            Log::info('IsreService: ML base_stake updated.', [
                'user_id' => Auth::id(),
                'new_stake' => $newStake
            ]);
        }

        // Mark as applied
        $recommendation->update([
            'is_applied' => true,
            'is_active' => false
        ]);

        return $recommendation->fresh();
    }

    // =========================================================================
    // Private helpers
    // =========================================================================

    private function averageDailyPnl(): float
    {
        $result = DB::table('trades')
            ->select([
                DB::raw('DATE(closed_at) as trade_date'),
                DB::raw('SUM(profit_loss) as daily_pnl'),
            ])
            ->where('user_id', Auth::id())
            ->whereIn('status', ['won', 'lost', 'tie'])
            ->whereNotNull('closed_at')
            ->where('closed_at', '>=', now()->subDays(30)->startOfDay())
            ->groupBy(DB::raw('DATE(closed_at)'))
            ->get();

        if ($result->isEmpty()) {
            return 0.0;
        }

        $totalPnl = $result->sum('daily_pnl');
        $days = $result->count();

        return $days > 0 ? (float) ($totalPnl / $days) : 0.0;
    }

    private function publishStakeUpdate(AiRecommendation $recommendation, float $newStake): void
    {
        $payload = json_encode([
            'command'           => 'update_base_stake',
            'user_id'           => Auth::id(),
            'new_stake'         => $newStake,
            'recommendation_id' => $recommendation->id,
            'action'            => $recommendation->recommendation_type,
            'dispatched_at'     => now()->toISOString(),
            'issued_by'         => 'laravel_isre',
        ], JSON_THROW_ON_ERROR);

        $recipients = (int) Redis::publish(self::TRADING_COMMANDS_CHANNEL, $payload);

        if ($recipients === 0) {
            Log::warning('IsreService: No Python subscribers received the stake update.');
        }
    }
}
