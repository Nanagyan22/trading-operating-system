<?php

// app/Services/AuditLogService.php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

final class AuditLogService
{
    public function __construct(
        private readonly Request $request
    ) {}

    // ─────────────────────────────────────────────
    // Core Logging
    // ─────────────────────────────────────────────

    /**
     * Persist an audit event for the given user.
     * Silently swallows exceptions so a logging failure
     * never breaks the primary application flow.
     */
    public function logEvent(
        User $user,
        string $action,
        ?array $payload = null
    ): void {
        try {
            AuditLog::create([
                'user_id'    => $user->id,
                'action'     => $action,
                'ip_address' => $this->resolveIpAddress(),
                'user_agent' => $this->request->userAgent(),
                'payload'    => $payload,
            ]);
        } catch (\Throwable $e) {
            Log::error('[AuditLogService] Failed to write audit log.', [
                'user_id' => $user->id,
                'action'  => $action,
                'error'   => $e->getMessage(),
            ]);
        }
    }

    // ─────────────────────────────────────────────
    // Querying
    // ─────────────────────────────────────────────

    /**
     * Returns paginated audit logs strictly scoped
     * to the currently authenticated user.
     */
    public function getUserLogs(int $perPage = 50): LengthAwarePaginator
    {
        return AuditLog::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * Returns paginated audit logs filtered by action type,
     * still scoped to the authenticated user.
     */
    public function getUserLogsByAction(
        string $action,
        int $perPage = 50
    ): LengthAwarePaginator {
        return AuditLog::where('user_id', Auth::id())
            ->where('action', $action)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * Returns the count of failed login attempts within
     * the last N minutes, scoped to the authenticated user.
     */
    public function recentFailedLoginCount(int $minutes = 60): int
    {
        return AuditLog::where('user_id', Auth::id())
            ->where('action', 'failed_login')
            ->where('created_at', '>=', now()->subMinutes($minutes))
            ->count();
    }

    // ─────────────────────────────────────────────
    // Internals
    // ─────────────────────────────────────────────

    /**
     * Resolves the real client IP address, respecting
     * trusted reverse-proxy headers when available.
     */
    private function resolveIpAddress(): string
    {
        $headers = [
            'HTTP_CF_CONNECTING_IP',   // Cloudflare
            'HTTP_X_REAL_IP',
            'HTTP_X_FORWARDED_FOR',
        ];

        foreach ($headers as $header) {
            $value = $this->request->server($header);
            if (!empty($value)) {
                // X-Forwarded-For can be a comma-separated list; take the first.
                return trim(explode(',', $value)[0]);
            }
        }

        return $this->request->ip() ?? '0.0.0.0';
    }
}
