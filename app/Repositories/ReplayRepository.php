<?php

// app/Repositories/ReplayRepository.php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Strategy;

use App\Models\ReplaySession;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * ReplayRepository
 *
 * CRITICAL: Every query that retrieves user data is scoped to
 *           Auth::id(). No exceptions. Controllers never touch the DB.
 */
final class ReplayRepository
{
    /**
     * Return all replay sessions for the current user, newest first.
     * Eager-loads the strategy name and the trade count aggregate.
     *
     * @return Collection<int, ReplaySession>
     */
    public function getAllSessions(): Collection
    {
        return ReplaySession::with('strategy')
            ->withCount('replayTrades')
            ->where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Find a single replay session by primary key, enforcing user ownership.
     * Eagerly loads all associated replay trades ordered by entry_time.
     *
     * Returns null when the session does not exist or does not belong to
     * the authenticated user (prevents data leakage).
     */
    public function getSessionById(int $id): ?ReplaySession
    {
        return ReplaySession::with([
                'strategy',
                'replayTrades' => fn ($q) => $q->orderBy('entry_time'),
            ])
            ->where('user_id', Auth::id())   // DATA ISOLATION GUARDRAIL
            ->where('id', $id)
            ->first();
    }

    /**
     * Persist a new replay session row.
     * The user_id is always injected from Auth::id() — never from user input.
     *
     * @param  array<string, mixed>  $data  Already-validated request data
     */
    public function createSession(array $data): ReplaySession
    {
        return ReplaySession::create([
            'user_id'         => Auth::id(),    // Always from auth — never user-supplied
            'strategy_id'     => $data['strategy_id']     ?? null,
            'asset'           => $data['asset'],
            'start_date'      => $data['start_date'],
            'end_date'        => $data['end_date'],
            'initial_balance' => $data['initial_balance'],
            'final_balance'   => null,          // Python populates this after completion
            'status'          => 'pending',
        ]);
    }

    /**
     * Update the status of a session (used internally by the service).
     * Ownership check ensures we never update another user's session.
     */
    public function updateStatus(int $sessionId, string $status): bool
    {
        return (bool) ReplaySession::where('user_id', Auth::id())
            ->where('id', $sessionId)
            ->update(['status' => $status]);
    }
}
