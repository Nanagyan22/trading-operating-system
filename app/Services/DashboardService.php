<?php

// app/Services/DashboardService.php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

final class DashboardService
{
    private const CLOSED_STATUSES = ['won', 'lost', 'tie'];
    private const OPEN_STATUSES = ['executing', 'pending'];

    public function getDashboardPayload(): array
    {
        $userId = Auth::id();

        return [
            // Account Balance
            'account_balance'      => $this->accountBalance($userId),

            // P&L
            'today_pnl'            => $this->todayPnl($userId),
            'overall_pnl'          => $this->overallPnl($userId),

            // Win Rates
            'win_rate_today'       => $this->winRateToday($userId),
            'win_rate_overall'     => $this->winRateOverall($userId),

            // Trade Counts
            'active_trades_count'  => $this->activeTradesCount($userId),
            'total_trades_today'   => $this->totalTradesToday($userId),
            'total_trades_overall' => $this->totalTradesOverall($userId),
            'wins_today'           => $this->winsToday($userId),
            'losses_today'         => $this->lossesToday($userId),

            // Data Tables
            'open_trades'          => $this->openTrades($userId),
            'recent_history'       => $this->recentHistory($userId),
        ];
    }

    private function accountBalance(int $userId): float
    {
        return (float) DB::table('trading_accounts')
            ->where('user_id', $userId)
            ->whereNull('deleted_at')
            ->sum('balance');
    }

    private function todayPnl(int $userId): float
    {
        $result = DB::table('trades')
            ->where('user_id', $userId)
            ->whereIn('status', self::CLOSED_STATUSES)
            ->whereDate('closed_at', today())
            ->sum('profit_loss');
        return round((float) $result, 2);
    }

    private function overallPnl(int $userId): float
    {
        $result = DB::table('trades')
            ->where('user_id', $userId)
            ->whereIn('status', self::CLOSED_STATUSES)
            ->sum('profit_loss');
        return round((float) $result, 2);
    }

    private function winRateToday(int $userId): float
    {
        $total = DB::table('trades')
            ->where('user_id', $userId)
            ->whereIn('status', self::CLOSED_STATUSES)
            ->whereDate('closed_at', today())
            ->count();

        if ($total === 0) return 0.0;

        $wins = DB::table('trades')
            ->where('user_id', $userId)
            ->where('status', 'won')
            ->whereDate('closed_at', today())
            ->count();

        return round(($wins / $total) * 100, 2);
    }

    private function winRateOverall(int $userId): float
    {
        $total = DB::table('trades')
            ->where('user_id', $userId)
            ->whereIn('status', self::CLOSED_STATUSES)
            ->count();

        if ($total === 0) return 0.0;

        $wins = DB::table('trades')
            ->where('user_id', $userId)
            ->where('status', 'won')
            ->count();

        return round(($wins / $total) * 100, 2);
    }

    private function activeTradesCount(int $userId): int
    {
        return (int) DB::table('trades')
            ->where('user_id', $userId)
            ->whereIn('status', self::OPEN_STATUSES)
            ->count();
    }

    private function totalTradesToday(int $userId): int
    {
        return (int) DB::table('trades')
            ->where('user_id', $userId)
            ->whereIn('status', self::CLOSED_STATUSES)
            ->whereDate('closed_at', today())
            ->count();
    }

    private function totalTradesOverall(int $userId): int
    {
        return (int) DB::table('trades')
            ->where('user_id', $userId)
            ->whereIn('status', self::CLOSED_STATUSES)
            ->count();
    }

    private function winsToday(int $userId): int
    {
        return (int) DB::table('trades')
            ->where('user_id', $userId)
            ->where('status', 'won')
            ->whereDate('closed_at', today())
            ->count();
    }

    private function lossesToday(int $userId): int
    {
        return (int) DB::table('trades')
            ->where('user_id', $userId)
            ->where('status', 'lost')
            ->whereDate('closed_at', today())
            ->count();
    }

    private function openTrades(int $userId): Collection
    {
        return DB::table('trades')
            ->select(['id', 'asset', 'direction', 'stake_amount', 'status', 'created_at'])
            ->where('user_id', $userId)
            ->whereIn('status', self::OPEN_STATUSES)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();
    }

    private function recentHistory(int $userId): Collection
    {
        return DB::table('trades')
            ->select(['id', 'asset', 'stake_amount', 'profit_loss', 'status', 'closed_at'])
            ->where('user_id', $userId)
            ->whereIn('status', self::CLOSED_STATUSES)
            ->orderByDesc('closed_at')
            ->limit(5)
            ->get();
    }
}
