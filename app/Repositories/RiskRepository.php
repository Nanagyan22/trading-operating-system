<?php

// app/Repositories/RiskRepository.php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\RiskSetting;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * CRITICAL: Every query is scoped to the authenticated user via
 *           where('user_id', Auth::id()).
 *           Controllers MUST NOT bypass this repository.
 */
final class RiskRepository
{
    // =========================================================================
    // RiskSetting CRUD
    // =========================================================================

    /**
     * Return all risk settings for the current user,
     * eager-loading the associated trading account.
     *
     * @return Collection<int, RiskSetting>
     */
    public function allForCurrentUser(): Collection
    {
        return RiskSetting::with('tradingAccount')
            ->where('user_id', Auth::id())
            ->orderBy('trading_account_id')
            ->get();
    }

    /**
     * Find a single risk setting by primary key, enforcing ownership.
     */
    public function findById(int $id): ?RiskSetting
    {
        return RiskSetting::with('tradingAccount')
            ->where('user_id', Auth::id())
            ->where('id', $id)
            ->first();
    }

    /**
     * Find the risk setting for a specific trading account.
     */
    public function findByAccount(int $tradingAccountId): ?RiskSetting
    {
        return RiskSetting::with('tradingAccount')
            ->where('user_id', Auth::id())
            ->where('trading_account_id', $tradingAccountId)
            ->first();
    }

    /**
     * Upsert risk settings for a trading account.
     *
     * @param  array<string, mixed>  $data
     */
    public function upsert(int $tradingAccountId, array $data): RiskSetting
    {
        /** @var RiskSetting $setting */
        $setting = RiskSetting::updateOrCreate(
            [
                'user_id'            => Auth::id(),
                'trading_account_id' => $tradingAccountId,
            ],
            $data
        );

        return $setting->load('tradingAccount');
    }

    /**
     * Trip the circuit breaker for an account (called by RiskService).
     * Only updates if the row belongs to the current user.
     */
    public function tripCircuitBreaker(int $tradingAccountId): bool
    {
        return (bool) RiskSetting::where('user_id', Auth::id())
            ->where('trading_account_id', $tradingAccountId)
            ->update([
                'is_circuit_broken'  => true,
                'circuit_broken_at'  => now(),
            ]);
    }

    /**
     * Reset (unlock) the circuit breaker for an account.
     * Only updates if the row belongs to the current user.
     */
    public function resetCircuitBreaker(int $tradingAccountId): bool
    {
        return (bool) RiskSetting::where('user_id', Auth::id())
            ->where('trading_account_id', $tradingAccountId)
            ->update([
                'is_circuit_broken' => false,
                'circuit_broken_at' => null,
            ]);
    }

    // =========================================================================
    // Live daily statistics (calculated from today's trades)
    // =========================================================================

    /**
     * Calculate today's realised P&L (profit is positive, loss is negative)
     * for a given trading account owned by the current user.
     *
     * Assumes a `trades` table with columns:
     *   - trading_account_id
     *   - user_id
     *   - profit          (signed decimal; negative = loss)
     *   - closed_at       (timestamp when trade was settled)
     *   - status          ('closed' | 'won' | 'lost' — adjust to your schema)
     *
     * Returns a float. A net losing day yields a NEGATIVE value.
     */
    public function todayRealizedPnl(int $tradingAccountId): float
    {
        $result = DB::table('trades')
            ->where('user_id', Auth::id())
            ->where('trading_account_id', $tradingAccountId)
            ->whereIn('status', ['closed', 'won', 'lost'])
            ->whereDate('closed_at', today())
            ->select(DB::raw('COALESCE(SUM(profit), 0) as total_pnl'))
            ->first();

        return (float) ($result->total_pnl ?? 0.0);
    }

    /**
     * Count how many trades have been executed today for a given account.
     *
     * Counts all trades created today regardless of outcome.
     */
    public function todayTradeCount(int $tradingAccountId): int
    {
        return (int) DB::table('trades')
            ->where('user_id', Auth::id())
            ->where('trading_account_id', $tradingAccountId)
            ->whereDate('created_at', today())
            ->count();
    }

    /**
     * Fetch a rich summary for the risk dashboard:
     * the setting row PLUS today's live stats in one call.
     *
     * Returns an associative array or null if no setting exists.
     *
     * @return array{
     *   setting: RiskSetting,
     *   today_pnl: float,
     *   today_trades: int,
     *   today_loss: float,
     *   loss_pct: float,
     *   trade_pct: float,
     * }|null
     */
    public function dashboardSummary(int $tradingAccountId): ?array
    {
        $setting = $this->findByAccount($tradingAccountId);

        if ($setting === null) {
            return null;
        }

        $todayPnl    = $this->todayRealizedPnl($tradingAccountId);
        $todayTrades = $this->todayTradeCount($tradingAccountId);
        $todayLoss   = $todayPnl < 0 ? abs($todayPnl) : 0.0;

        return [
            'setting'      => $setting,
            'today_pnl'    => $todayPnl,
            'today_trades' => $todayTrades,
            'today_loss'   => $todayLoss,
            'loss_pct'     => $setting->lossLimitPercentage($todayLoss),
            'trade_pct'    => $setting->tradeLimitPercentage($todayTrades),
        ];
    }
}
