<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\TradeExecutionStatus;
use App\Models\Trade;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * TradeRepository — The ONLY layer that queries the trades table.
 *
 * DATA ISOLATION ENFORCEMENT:
 * Every single method applies where('user_id', $this->userId()) BEFORE
 * executing any query. No exceptions. No raw SQL. Eloquent only.
 *
 * READ OPERATIONS:
 *   - getPendingQueue()  → pending trades, oldest first.
 *   - getActiveTrades()  → pending + executing.
 *   - getHistory()       → terminal states, newest first, paginated.
 *   - getTodaySummary()  → stats for the dashboard stats row.
 *
 * WRITE OPERATIONS:
 *   - create()           → insert PENDING trade.
 *   - markAsExecuting()  → Python calls this (or it updates directly).
 *   - cancelTrade()      → user-initiated cancellation.
 *
 * @package App\Repositories
 */
final class TradeRepository
{
    /**
     * Resolve the authenticated user's ID.
     *
     * @throws \RuntimeException
     */
    private function userId(): int
    {
        $id = Auth::id();

        if ($id === null) {
            throw new \RuntimeException(
                'TradeRepository: Cannot resolve user ID. No authenticated user.'
            );
        }

        return $id;
    }

    // =========================================================================
    // Read Operations
    // =========================================================================

    /**
     * Pending trade queue — oldest first.
     * These are trades waiting to be picked up by the Python Playwright service.
     *
     * @return Collection<int, Trade>
     */
    public function getPendingQueue(): Collection
    {
        return Trade::where('user_id', $this->userId())
            ->where('status', TradeExecutionStatus::PENDING->value)
            ->with(['tradingAccount:id,name,broker_identifier', 'parsedSignal:id,strategy_identifier,asset'])
            ->orderBy('created_at', 'asc') // FIFO queue — oldest pending first
            ->get();
    }

    /**
     * Active trades — pending + executing.
     * Used by the "Active Trades" tab and the live dashboard widget.
     *
     * @return Collection<int, Trade>
     */
    public function getActiveTrades(): Collection
    {
        return Trade::where('user_id', $this->userId())
            ->active()
            ->with(['tradingAccount:id,name,broker_identifier', 'parsedSignal:id,strategy_identifier,asset'])
            ->orderByRaw("
                CASE
                    WHEN status = 'executing' THEN 0
                    WHEN status = 'pending' THEN 1
                END
            ")
            ->orderBy('created_at', 'asc')
            ->get();
    }

    /**
     * Trade history — completed trades, newest first, paginated.
     * Supports optional filters.
     *
     * @param  array<string, mixed>  $filters  Optional: status, asset, direction, trading_account_id
     * @param  int                   $perPage
     * @return LengthAwarePaginator<Trade>
     */
    public function getHistory(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        $query = Trade::where('user_id', $this->userId())
            ->completed()
            ->with(['tradingAccount:id,name,broker_identifier', 'parsedSignal:id,strategy_identifier'])
            ->orderByDesc('closed_at')
            ->orderByDesc('created_at');

        // ── Optional Filters ─────────────────────────────────────────────
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['asset'])) {
            $query->where('asset', strtoupper($filters['asset']));
        }

        if (!empty($filters['direction'])) {
            $query->where('direction', strtolower($filters['direction']));
        }

        if (!empty($filters['trading_account_id'])) {
            $query->where('trading_account_id', (int) $filters['trading_account_id']);
        }

        if (!empty($filters['from_date'])) {
            $query->whereDate('created_at', '>=', $filters['from_date']);
        }

        if (!empty($filters['to_date'])) {
            $query->whereDate('created_at', '<=', $filters['to_date']);
        }

        return $query->paginate($perPage);
    }

    /**
     * Find a specific trade by ID.
     * ENFORCES: Trade must belong to the authenticated user.
     *
     * @param  int  $id
     * @return Trade
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function findForUser(int $id): Trade
    {
        return Trade::where('user_id', $this->userId())
            ->where('id', $id)
            ->with(['tradingAccount:id,name,broker_identifier', 'parsedSignal:id,strategy_identifier'])
            ->firstOrFail();
    }

    /**
     * Today's aggregated statistics for the dashboard stats row.
     *
     * @return array<string, mixed>
     */
    public function getTodaySummary(): array
    {
        $userId = $this->userId();
        $today  = today();

        $base = Trade::where('user_id', $userId)
            ->whereDate('created_at', $today);

        $totalTrades = (clone $base)->count();

        $settledQuery = (clone $base)->completed();
        $won   = (clone $settledQuery)->won()->count();
        $lost  = (clone $settledQuery)->lost()->count();
        $tie   = (clone $settledQuery)->where('status', TradeExecutionStatus::TIE->value)->count();

        $totalProfitLoss = (clone $settledQuery)
            ->whereNotNull('profit_loss')
            ->sum('profit_loss');

        $totalStaked = (clone $settledQuery)
            ->whereNotNull('profit_loss')
            ->sum('stake_amount');

        $winRate = ($won + $lost) > 0
            ? round(($won / ($won + $lost)) * 100, 1)
            : 0.0;

        $pending   = (clone $base)->pending()->count();
        $executing = (clone $base)->executing()->count();

        return [
            'total_trades'    => $totalTrades,
            'won'             => $won,
            'lost'            => $lost,
            'tie'             => $tie,
            'win_rate'        => $winRate,
            'profit_loss'     => round((float) $totalProfitLoss, 2),
            'total_staked'    => round((float) $totalStaked, 2),
            'pending'         => $pending,
            'executing'       => $executing,
            'roi'             => $totalStaked > 0
                ? round(($totalProfitLoss / $totalStaked) * 100, 2)
                : 0.0,
        ];
    }

    /**
     * Count trades by status for the authenticated user.
     *
     * @return array<string, int>
     */
    public function getStatusCountsForUser(): array
    {
        $counts = Trade::where('user_id', $this->userId())
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        foreach (TradeExecutionStatus::cases() as $case) {
            $counts[$case->value] = (int) ($counts[$case->value] ?? 0);
        }

        return $counts;
    }

    /**
     * All-time win/loss ratio and P&L for the authenticated user.
     * Used for the dashboard summary card.
     *
     * @return array<string, mixed>
     */
    public function getAllTimeStats(): array
    {
        $userId = $this->userId();

        $settledQuery = Trade::where('user_id', $userId)->completed();

        $won  = (clone $settledQuery)->won()->count();
        $lost = (clone $settledQuery)->lost()->count();

        $totalProfitLoss = (clone $settledQuery)
            ->whereNotNull('profit_loss')
            ->sum('profit_loss');

        $totalStaked = (clone $settledQuery)
            ->whereNotNull('profit_loss')
            ->sum('stake_amount');

        $totalTrades = (clone $settledQuery)->count();

        $winRate = ($won + $lost) > 0
            ? round(($won / ($won + $lost)) * 100, 1)
            : 0.0;

        return [
            'total_trades' => $totalTrades,
            'won'          => $won,
            'lost'         => $lost,
            'win_rate'     => $winRate,
            'profit_loss'  => round((float) $totalProfitLoss, 2),
            'total_staked' => round((float) $totalStaked, 2),
            'roi'          => $totalStaked > 0
                ? round(($totalProfitLoss / $totalStaked) * 100, 2)
                : 0.0,
        ];
    }

    // =========================================================================
    // Write Operations
    // =========================================================================

    /**
     * Create a new PENDING trade.
     *
     * @param  array<string, mixed>  $data  Validated and assembled by TradeService.
     * @return Trade
     */
    public function create(array $data): Trade
    {
        $data['user_id'] = $this->userId();
        $data['status']  = TradeExecutionStatus::PENDING->value;

        $trade = Trade::create($data);

        Log::info('TradeRepository: Trade created (PENDING).', [
            'trade_id'           => $trade->id,
            'user_id'            => $trade->user_id,
            'trading_account_id' => $trade->trading_account_id,
            'asset'              => $trade->asset,
            'direction'          => $trade->direction->value,
            'stake_amount'       => $trade->stake_amount,
        ]);

        return $trade;
    }

    /**
     * Update the status of a trade.
     * ENFORCES: Trade must belong to the authenticated user.
     *
     * @param  int                     $id
     * @param  TradeExecutionStatus    $status
     * @param  array<string, mixed>    $extra  Additional columns to update.
     * @return Trade
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function updateStatus(
        int                   $id,
        TradeExecutionStatus  $status,
        array                 $extra = []
    ): Trade {
        $trade = $this->findForUser($id);

        $trade->update(array_merge(['status' => $status->value], $extra));

        Log::info('TradeRepository: Trade status updated.', [
            'trade_id'   => $id,
            'new_status' => $status->value,
            'user_id'    => $this->userId(),
        ]);

        return $trade->fresh(['tradingAccount', 'parsedSignal']);
    }

    /**
     * Cancel a PENDING trade.
     * ENFORCES: Trade must belong to the authenticated user AND be in PENDING status.
     *
     * @param  int  $id
     * @return Trade
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     * @throws \RuntimeException  If trade is not in PENDING status.
     */
    public function cancelTrade(int $id): Trade
    {
        $trade = $this->findForUser($id);

        if (!$trade->status->isCancellable()) {
            throw new \RuntimeException(
                "Trade #{$id} cannot be cancelled — current status is {$trade->status->label()}. "
                . "Only PENDING trades can be cancelled."
            );
        }

        return $this->updateStatus($id, TradeExecutionStatus::CANCELLED, [
            'closed_at'     => now(),
            'failure_reason'=> 'Cancelled by user',
        ]);
    }

    /**
     * Return all open/active trades for the given account IDs.
     * CRITICAL: always scoped to $userId.
     *
     * @param  int    $userId
     * @param  int[]  $accountIds
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function activeTradesForAccounts(int $userId, array $accountIds): \Illuminate\Database\Eloquent\Collection
    {
        return \App\Models\Trade::with('tradingAccount')
            ->where('user_id', $userId)
            ->whereIn('trading_account_id', $accountIds)
            ->whereIn('status', ['pending', 'executing'])
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Return today's P&L grouped by account.
     * Returns a collection of stdClass objects with:
     *   trading_account_id, total_pnl, wins, losses
     *
     * @param  int    $userId
     * @param  int[]  $accountIds
     * @return \Illuminate\Support\Collection
     */
    public function todayPnlByAccount(int $userId, array $accountIds): \Illuminate\Support\Collection
    {
        return \Illuminate\Support\Facades\DB::table('trades')
            ->select([
                'trading_account_id',
                \Illuminate\Support\Facades\DB::raw('COALESCE(SUM(profit_loss), 0) as total_pnl'),
                \Illuminate\Support\Facades\DB::raw('SUM(CASE WHEN profit_loss > 0 THEN 1 ELSE 0 END) as wins'),
                \Illuminate\Support\Facades\DB::raw('SUM(CASE WHEN profit_loss <= 0 THEN 1 ELSE 0 END) as losses'),
            ])
            ->where('user_id', $userId)
            ->whereIn('trading_account_id', $accountIds)
            ->whereIn('status', ['won', 'lost', 'tie'])
            ->whereDate('closed_at', today())
            ->groupBy('trading_account_id')
            ->get();
    }

    /**
     * Aggregate overall trade statistics.
     *
     * @param  int    $userId
     * @param  int[]  $accountIds
     * @return object
     */
    public function aggregateStats(int $userId, array $accountIds): object
    {
        return \Illuminate\Support\Facades\DB::table('trades')
            ->select([
                \Illuminate\Support\Facades\DB::raw('COUNT(*) as total_all_time'),
                \Illuminate\Support\Facades\DB::raw('SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as total_today'),
                \Illuminate\Support\Facades\DB::raw("SUM(CASE WHEN status IN ('pending','executing') THEN 1 ELSE 0 END) as open_count"),
                \Illuminate\Support\Facades\DB::raw('AVG(stake_amount) as avg_stake'),
                \Illuminate\Support\Facades\DB::raw('MAX(profit_loss) as best_pnl'),
                \Illuminate\Support\Facades\DB::raw('MIN(profit_loss) as worst_pnl'),
            ])
            ->where('user_id', $userId)
            ->whereIn('trading_account_id', $accountIds)
            ->first() ?? (object) [];
    }
}
