<?php

// app/Http/Controllers/AuditLogController.php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class AuditLogController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {}

    // ─────────────────────────────────────────────
    // Index: Paginated Audit Log Viewer
    // ─────────────────────────────────────────────

    public function index(Request $request): View
    {
        $perPage = (int) $request->get('per_page', 25);

        // Clamp per_page to a safe range to prevent abuse.
        $perPage = max(10, min($perPage, 100));

        $action = $request->get('action');

        $logs = $action
            ? $this->auditLogService->getUserLogsByAction($action, $perPage)
            : $this->auditLogService->getUserLogs($perPage);

        $recentFailures = $this->auditLogService->recentFailedLoginCount(60);

        $availableActions = [
            'login',
            'logout',
            'failed_login',
            'settings_updated',
            'password_changed',
            'two_fa_enabled',
            'two_fa_disabled',
            'api_key_created',
            'api_key_revoked',
        ];

        return view('audit-logs.index', compact(
            'logs',
            'recentFailures',
            'availableActions',
            'action',
        ));
    }
}
