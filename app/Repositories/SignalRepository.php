<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\SignalStatus;
use App\Models\ParsedSignal;
use App\Models\RawSignal;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * SignalRepository — The ONLY layer that queries raw_signals and parsed_signals.
 *
 * DATA ISOLATION ENFORCEMENT:
 * Every method that retrieves user data applies where('user_id', $this->userId())
 * BEFORE executing any query. No exceptions. No raw SQL. Eloquent only.
 */
final class SignalRepository
{
    private function userId(): int
    {
        $id = Auth::id();

        if ($id === null) {
            throw new \RuntimeException(
                'SignalRepository: Cannot resolve user ID. No authenticated user.'
            );
        }

        return $id;
    }

    // =========================================================================
    // Parsed Signals — Read Operations
    // =========================================================================

    public function getPaginatedFeed(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        $query = ParsedSignal::where('user_id', $this->userId())
            ->with(['rawSignal:id,raw_text,source_type,channel_id,received_at,sender_name'])
            ->orderByDesc('signal_issued_at');

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['asset'])) {
            $query->where('asset', strtoupper($filters['asset']));
        }
        if (!empty($filters['strategy_identifier'])) {
            $query->where('strategy_identifier', $filters['strategy_identifier']);
        }
        if (!empty($filters['direction'])) {
            $query->where('direction', strtolower($filters['direction']));
        }

        return $query->paginate($perPage);
    }

    public function getRecentForUser(int $limit = 20): Collection
    {
        return ParsedSignal::where('user_id', $this->userId())
            ->with(['rawSignal:id,raw_text,source_type,sender_name'])
            ->orderByDesc('signal_issued_at')
            ->limit($limit)
            ->get();
    }

    public function getPendingForUser(): Collection
    {
        return ParsedSignal::where('user_id', $this->userId())
            ->where('status', SignalStatus::PENDING->value)
            ->orderByDesc('signal_issued_at')
            ->get();
    }

    public function findForUser(int $id): ParsedSignal
    {
        return ParsedSignal::where('user_id', $this->userId())
            ->where('id', $id)
            ->firstOrFail();
    }

    public function getStatusCountsForUser(): array
    {
        $counts = ParsedSignal::where('user_id', $this->userId())
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        foreach (SignalStatus::cases() as $case) {
            $counts[$case->value] = (int) ($counts[$case->value] ?? 0);
        }

        return $counts;
    }

    public function getRecentRawSignals(int $limit = 10): Collection
    {
        return RawSignal::where('user_id', $this->userId())
            ->with(['parsedSignal:id,raw_signal_id,status,asset,direction'])
            ->orderByDesc('received_at')
            ->limit($limit)
            ->get();
    }

    // =========================================================================
    // Parsed Signals — Write Operations
    // =========================================================================

    public function createParsedSignal(array $data): ParsedSignal
    {
        $data['user_id'] = $this->userId();
        $data['status']  = $data['status'] ?? SignalStatus::PENDING->value;

        if (empty($data['expires_at'])) {
            $data['expires_at'] = now()->addSeconds((int) $data['duration_seconds']);
        }

        $signal = ParsedSignal::create($data);

        Log::info('SignalRepository: ParsedSignal created.', [
            'signal_id'   => $signal->id,
            'user_id'     => $signal->user_id,
            'asset'       => $signal->asset,
            'direction'   => $signal->direction->value,
            'is_manual'   => $signal->isManual(),
        ]);

        return $signal;
    }

    public function updateSignalStatus(
        int          $id,
        SignalStatus $status,
        array        $extra = []
    ): ParsedSignal {
        $signal = $this->findForUser($id);
        $signal->update(array_merge(['status' => $status->value], $extra));
        return $signal->fresh();
    }

    public function ignoreSignal(int $id, string $reason = 'User dismissed'): ParsedSignal
    {
        return $this->updateSignalStatus($id, SignalStatus::IGNORED, [
            'ignore_reason' => $reason,
        ]);
    }

    public function markAsQueued(int $id): ParsedSignal
    {
        return $this->updateSignalStatus($id, SignalStatus::QUEUED, [
            'queued_at' => now(),
        ]);
    }

    // =========================================================================
    // LIVE DASHBOARD FEED (UPDATED TO MATCH SINGLE VIEW)
    // =========================================================================

    public function recentForAccounts(int $userId, array $accountIds, int $limit = 20): \Illuminate\Database\Eloquent\Collection {
        return \App\Models\ParsedSignal::where("user_id", $userId)
            ->with(['rawSignal:id,raw_text,source_type,sender_name']) // Load the raw text and sender name
            ->whereNotNull("asset") // Block empty records
            ->where("asset", "!=", "") // Block empty records
            ->orderByDesc("signal_issued_at") // Match Single view order
            ->limit($limit)
            ->get();
    }
}
