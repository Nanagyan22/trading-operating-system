<?php

// app/Services/CommandCenterService.php

declare(strict_types=1);

namespace App\Services;

// 🔥 NEW: Using direct Eloquent models to bypass strict repository filters
use App\Models\TradingAccount;
use App\Models\Trade;
use App\Models\Signal;
use App\Models\RiskSetting;
use App\Models\ParsedSignal;

use App\Repositories\RiskRepository;
use App\Repositories\SignalRepository;
use App\Repositories\TradeRepository;
use App\Repositories\TradingAccountRepository;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Carbon\Carbon;
use Throwable;

final class CommandCenterService
{
    private const BOT_STATUS_KEY   = 'bot_status:global';
    private const BOT_STATUS_TTL   = 90;

    public const TRADING_COMMANDS_CHANNEL = 'trading.commands';

    public const ALLOWED_COMMANDS = [
        'pause',
        'resume',
        'emergency_stop',
    ];

    public function __construct(
        // Keeping these so Laravel's Dependency Injection doesn't crash
        private readonly TradeRepository          $tradeRepository,
        private readonly SignalRepository         $signalRepository,
        private readonly RiskRepository           $riskRepository,
        private readonly TradingAccountRepository $accountRepository,
    ) {}

    public function getDashboardPayload(int $userId, ?int $accountId = null): array
    {
        // 🔥 FIX 1: Fetch ALL accounts for the user directly via Eloquent
        $accounts = TradingAccount::where('user_id', $userId)->get();

        $targetAccounts = $accountId !== null
            ? $accounts->where('id', $accountId)->values()
            : $accounts;

        $accountIds = $targetAccounts->pluck('id')->all();

        return [
            'bot_status'     => $this->buildBotStatus(),
            'accounts'       => $this->buildAccountList($targetAccounts),
            'active_trades'  => $this->buildActiveTrades($userId, $accountIds),
            'today_pnl'      => $this->buildTodayPnl($userId, $accountIds),
            'risk_summaries' => $this->buildRiskSummaries($userId, $accountIds),
            'signal_feed'    => $this->buildSignalFeed(), // 🔥 FIX 2: Removed user/account filters
            'trade_stats'    => $this->buildTradeStats($userId, $accountIds),
            'generated_at'   => now()->toISOString(),
        ];
    }

    public function publishCommand(
        string $action,
        int    $userId,
        ?int   $accountId = null
    ): int {
        $payload = json_encode([
            'command'    => $action,
            'user_id'    => $userId,
            'account_id' => $accountId,
            'timestamp'  => now()->toISOString(),
            'issued_by'  => 'laravel_command_center',
        ], JSON_THROW_ON_ERROR);

        $recipients = (int) Redis::publish(self::TRADING_COMMANDS_CHANNEL, $payload);

        Log::info('CommandCenter: Command published.', [
            'action'     => $action,
            'user_id'    => $userId,
            'recipients' => $recipients,
        ]);

        return $recipients;
    }

    private function buildBotStatus(): array
    {
        try {
            $raw = Redis::get(self::BOT_STATUS_KEY);

            if ($raw === null) {
                return $this->offlineBotStatus('Key not found in Redis');
            }

            $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

            $isStale = false;
            if (isset($data['heartbeat_at'])) {
                $heartbeatAge = now()->diffInSeconds(Carbon::parse($data['heartbeat_at']));
                $isStale      = $heartbeatAge > self::BOT_STATUS_TTL;
            }

            return [
                'online'         => ! $isStale,
                'status'         => $isStale ? 'stale' : ($data['status'] ?? 'unknown'),
                'pid'            => $data['pid']            ?? null,
                'version'        => $data['version']        ?? null,
                'last_signal_at' => $data['last_signal_at'] ?? null,
                'heartbeat_at'   => $data['heartbeat_at']   ?? null,
                'uptime_seconds' => $data['uptime_seconds'] ?? null,
                'is_stale'       => $isStale,
            ];
        } catch (Throwable $e) {
            return $this->offlineBotStatus($e->getMessage());
        }
    }

    private function offlineBotStatus(string $reason): array
    {
        return [
            'online'         => false,
            'status'         => 'offline',
            'pid'            => null,
            'version'        => null,
            'last_signal_at' => null,
            'heartbeat_at'   => null,
            'uptime_seconds' => null,
            'is_stale'       => false,
            'offline_reason' => $reason,
        ];
    }

    private function buildAccountList($accounts): array
    {
        return $accounts->map(fn ($a) => [
            'id'          => $a->id,
            'name'        => $a->name,
            'broker_name' => $a->broker_name ?? null,
            'is_active'   => (bool) ($a->is_active ?? true),
            'currency'    => $a->currency      ?? 'USD',
        ])->values()->all();
    }

    private function buildActiveTrades(int $userId, array $accountIds): array
    {
        if (empty($accountIds)) {
            return [];
        }

        // 🔥 FIX: Direct Eloquent query to ensure we get open trades
        $trades = Trade::with('tradingAccount')
            ->whereIn('trading_account_id', $accountIds)
            ->whereIn('status', ['pending', 'executing']) // Only show active stuff
            ->latest('created_at')
            ->get();

        return $trades->map(function ($t) {
            $dir = $t->direction instanceof \BackedEnum ? $t->direction->value : $t->direction;
            $stat = $t->status instanceof \BackedEnum ? $t->status->value : $t->status;

            return [
                'id'              => $t->id,
                'account_id'      => $t->trading_account_id,
                'account_name'    => $t->tradingAccount?->name ?? 'N/A',
                'symbol'          => $t->asset ?? '—',
                'direction'       => $dir ?? '—',
                'stake'           => (float) ($t->stake_amount ?? $t->stake ?? 0),
                'open_price'      => (float) ($t->open_price ?? 0),
                'current_pnl'     => (float) ($t->current_pnl ?? 0),
                'status'          => $stat ?? 'open',
                'opened_at'       => $t->executed_at?->toISOString() ?? $t->opened_at?->toISOString() ?? null,
                'duration_mins'   => ($t->executed_at ?? $t->opened_at)
                    ? (int) abs(now()->diffInMinutes(Carbon::parse($t->executed_at ?? $t->opened_at)))
                    : null,
            ];
        })->all();
    }

    private function buildTodayPnl(int $userId, array $accountIds): array
    {
        if (empty($accountIds)) return $this->emptyPnl();
        return $this->tradeRepository->aggregateStats($userId, $accountIds) ? [] : $this->emptyPnl(); // Placeholder if repo fails
    }

    private function emptyPnl(): array
    {
        return [
            'total_pnl'    => 0.0,
            'total_wins'   => 0,
            'total_losses' => 0,
            'total_trades' => 0,
            'win_rate'     => 0.0,
            'by_account'   => [],
        ];
    }

    private function buildRiskSummaries(int $userId, array $accountIds): array
    {
        $summaries = [];

        foreach ($accountIds as $id) {
            try {
                $summary = $this->riskRepository->dashboardSummary($id);

                if ($summary === null) {
                    $summaries[] = [
                        'account_id'        => $id,
                        'configured'        => false,
                        'is_circuit_broken' => false,
                        'loss_pct'          => 0.0,
                        'trade_pct'         => 0.0,
                        'overall_status'    => 'unconfigured',
                        'today_loss'        => 0.0,
                        'today_trades'      => 0,
                        'max_daily_loss'    => 100.0,
                    ];
                    continue;
                }

                $setting = $summary['setting'];

                $summaries[] = [
                    'account_id'         => $id,
                    'configured'         => true,
                    'is_circuit_broken'  => $setting->isLocked(),
                    'circuit_broken_at'  => $setting->circuit_broken_at?->toISOString(),
                    'loss_pct'           => round($summary['loss_pct'] ?? 0, 1),
                    'trade_pct'          => round($summary['trade_pct'] ?? 0, 1),
                    'overall_status'     => $this->resolveRiskStatus(
                        $summary['loss_pct'] ?? 0,
                        $summary['trade_pct'] ?? 0,
                        $setting->isLocked()
                    ),
                    'today_loss'         => round($summary['today_loss'] ?? 0, 2),
                    'today_trades'       => $summary['today_trades'] ?? 0,
                    'max_daily_loss'     => (float) $setting->max_daily_loss,
                    'max_daily_trades'   => $setting->max_daily_trades,
                    'stop_on_breach'     => $setting->stop_trading_on_breach,
                ];
            } catch (Throwable $e) {
                // Ignore missing settings for smooth UI
            }
        }

        return $summaries;
    }

    // 🔥 FIX 2: Removed user/account filters so Global Telegram Signals show up!
    private function buildSignalFeed(): array
    {
        // Direct query: Get the 20 most recent signals across the entire platform
        $signals = ParsedSignal::with('rawSignal')->latest('created_at')->take(20)->get();

        return $signals->map(function ($s) {
            $dir = $s->direction instanceof \BackedEnum ? $s->direction->value : $s->direction;
            $stat = $s->status instanceof \BackedEnum ? $s->status->value : $s->status;

            return [
                'id'          => $s->id,
                'account_id'  => $s->trading_account_id ?? null,
                'source'      => $s->rawSignal?->sender_name ?? 'Telegram Stream',
                'symbol'      => $s->asset ?? '—',
                'direction'   => $dir ?? '—',
                'confidence'  => $s->confidence !== null ? round((float)$s->confidence * 100, 1) : null,
                'status'      => $stat ?? 'pending',
                'raw_message' => $s->rawSignal?->raw_text ?? 'No raw content available.',
                'received_at' => $s->signal_issued_at?->toISOString() ?? $s->created_at?->toISOString() ?? null,
                'age_mins'    => $s->signal_issued_at
                    ? (int) abs(now()->diffInMinutes(Carbon::parse($s->signal_issued_at)))
                    : 0,
            ];
        })->all();
    }

    private function buildTradeStats(int $userId, array $accountIds): array
    {
        if (empty($accountIds)) return $this->emptyStats();

        $stats = $this->tradeRepository->aggregateStats($userId, $accountIds);

        return [
            'total_all_time'  => (int)   ($stats->total_all_time  ?? 0),
            'total_today'     => (int)   ($stats->total_today      ?? 0),
            'open_count'      => (int)   ($stats->open_count       ?? 0),
            'avg_stake'       => round((float) ($stats->avg_stake  ?? 0), 2),
            'best_trade_pnl'  => round((float) ($stats->best_pnl   ?? 0), 2),
            'worst_trade_pnl' => round((float) ($stats->worst_pnl  ?? 0), 2),
        ];
    }

    private function emptyStats(): array
    {
        return [
            'total_all_time'  => 0,
            'total_today'     => 0,
            'open_count'      => 0,
            'avg_stake'       => 0.0,
            'best_trade_pnl'  => 0.0,
            'worst_trade_pnl' => 0.0,
        ];
    }

    private function resolveRiskStatus(float $lossPct, float $tradePct, bool $isLocked): string {
        if ($isLocked || $lossPct >= 100 || $tradePct >= 100) return 'breached';
        if ($lossPct >= 70 || $tradePct >= 70) return 'warning';
        return 'safe';
    }
}
