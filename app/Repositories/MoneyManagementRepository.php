<?php

// app/Repositories/MoneyManagementRepository.php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\MoneyManagementSetting;
use App\Models\BalanceSnapshot;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * CRITICAL: Every query is scoped to the authenticated user via
 *           where('user_id', Auth::id()).
 *           Controllers MUST NOT bypass this repository to query the DB.
 */
final class MoneyManagementRepository
{
    // =========================================================================
    // MoneyManagementSetting queries
    // =========================================================================

    /**
     * Return all settings belonging to the current user,
     * eager-loading the associated trading account.
     *
     * @return Collection<int, MoneyManagementSetting>
     */
    public function allSettingsForCurrentUser(): Collection
    {
        return MoneyManagementSetting::with('tradingAccount')
            ->where('user_id', Auth::id())
            ->orderBy('trading_account_id')
            ->get();
    }

    /**
     * Find a single setting by its primary key, enforcing user ownership.
     * Returns null when not found or not owned by the current user.
     */
    public function findSettingById(int $id): ?MoneyManagementSetting
    {
        return MoneyManagementSetting::with('tradingAccount')
            ->where('user_id', Auth::id())
            ->where('id', $id)
            ->first();
    }

    /**
     * Find the setting for a specific trading account owned by the current user.
     */
    public function findSettingByAccount(int $tradingAccountId): ?MoneyManagementSetting
    {
        return MoneyManagementSetting::with('tradingAccount')
            ->where('user_id', Auth::id())
            ->where('trading_account_id', $tradingAccountId)
            ->first();
    }

    /**
     * Create or update (upsert) a money management setting.
     * The unique key is (user_id, trading_account_id).
     *
     * @param  array<string, mixed>  $data
     */
    public function upsertSetting(int $tradingAccountId, array $data): MoneyManagementSetting
    {
        /** @var MoneyManagementSetting $setting */
        $setting = MoneyManagementSetting::updateOrCreate(
            [
                'user_id'           => Auth::id(),
                'trading_account_id' => $tradingAccountId,
            ],
            $data
        );

        // Reload with relationship so callers always get a fully-hydrated model.
        return $setting->load('tradingAccount');
    }

    /**
     * Delete a setting — only if it belongs to the current user.
     */
    public function deleteSetting(int $id): bool
    {
        return (bool) MoneyManagementSetting::where('user_id', Auth::id())
            ->where('id', $id)
            ->delete();
    }

    // =========================================================================
    // BalanceSnapshot queries
    // =========================================================================

    /**
     * Return recent snapshots for a given trading account, newest first.
     *
     * @return Collection<int, BalanceSnapshot>
     */
    public function recentSnapshots(int $tradingAccountId, int $limit = 30): Collection
    {
        return BalanceSnapshot::where('user_id', Auth::id())
            ->where('trading_account_id', $tradingAccountId)
            ->orderByDesc('snapshot_date')
            ->limit($limit)
            ->get();
    }

    /**
     * Retrieve the most recent balance snapshot for a trading account.
     */
    public function latestSnapshot(int $tradingAccountId): ?BalanceSnapshot
    {
        return BalanceSnapshot::where('user_id', Auth::id())
            ->where('trading_account_id', $tradingAccountId)
            ->orderByDesc('snapshot_date')
            ->first();
    }

    /**
     * Record today's balance for a trading account (upsert by date).
     */
    public function recordSnapshot(int $tradingAccountId, float $balance): BalanceSnapshot
    {
        /** @var BalanceSnapshot $snapshot */
        $snapshot = BalanceSnapshot::updateOrCreate(
            [
                'user_id'           => Auth::id(),
                'trading_account_id' => $tradingAccountId,
                'snapshot_date'     => now()->toDateString(),
            ],
            ['balance' => $balance]
        );

        return $snapshot;
    }
}
