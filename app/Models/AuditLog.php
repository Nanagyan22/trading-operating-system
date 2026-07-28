<?php

// app/Models/AuditLog.php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AuditLog extends Model
{
    use HasFactory;

    protected $table = 'audit_logs';

    protected $fillable = [
        'user_id',
        'action',
        'ip_address',
        'user_agent',
        'payload',
    ];

    protected $casts = [
        'payload'    => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // ─────────────────────────────────────────────
    // Relationships
    // ─────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // ─────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────

    /**
     * Returns Tailwind CSS badge classes based on the action type.
     */
    public function badgeColor(): string
    {
        return match ($this->action) {
            'login'            => 'bg-green-500/20 text-green-400 ring-1 ring-green-500/40',
            'logout'           => 'bg-gray-500/20 text-gray-400 ring-1 ring-gray-500/40',
            'failed_login'     => 'bg-red-500/20 text-red-400 ring-1 ring-red-500/40',
            'settings_updated' => 'bg-blue-500/20 text-blue-400 ring-1 ring-blue-500/40',
            'password_changed' => 'bg-yellow-500/20 text-yellow-400 ring-1 ring-yellow-500/40',
            'two_fa_enabled'   => 'bg-purple-500/20 text-purple-400 ring-1 ring-purple-500/40',
            'two_fa_disabled'  => 'bg-orange-500/20 text-orange-400 ring-1 ring-orange-500/40',
            'api_key_created'  => 'bg-cyan-500/20 text-cyan-400 ring-1 ring-cyan-500/40',
            'api_key_revoked'  => 'bg-rose-500/20 text-rose-400 ring-1 ring-rose-500/40',
            default            => 'bg-slate-500/20 text-slate-400 ring-1 ring-slate-500/40',
        };
    }

    /**
     * Returns a human-readable label for the action.
     */
    public function actionLabel(): string
    {
        return match ($this->action) {
            'login'            => 'Login',
            'logout'           => 'Logout',
            'failed_login'     => 'Failed Login',
            'settings_updated' => 'Settings Updated',
            'password_changed' => 'Password Changed',
            'two_fa_enabled'   => '2FA Enabled',
            'two_fa_disabled'  => '2FA Disabled',
            'api_key_created'  => 'API Key Created',
            'api_key_revoked'  => 'API Key Revoked',
            default            => ucwords(str_replace('_', ' ', $this->action)),
        };
    }

    /**
     * Returns the action icon SVG path for rendering inline icons.
     */
    public function actionIcon(): string
    {
        return match ($this->action) {
            'login'            => 'M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9',
            'logout'           => 'M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75',
            'failed_login'     => 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z',
            'settings_updated' => 'M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
            default            => 'M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z',
        };
    }
}
