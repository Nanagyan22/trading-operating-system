<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * TradingAccountStatus — Lifecycle state of a user's trading account connection.
 *
 * The Python Playwright service updates the 'status' column in the shared
 * MySQL database after attempting to connect and verify credentials.
 */
enum TradingAccountStatus: string
{
    case PENDING_VERIFICATION = 'pending_verification';
    case VERIFIED             = 'verified';
    case CONNECTION_ERROR     = 'connection_error';
    case SUSPENDED            = 'suspended';
    case DISCONNECTED         = 'disconnected';

    public function label(): string
    {
        return match($this) {
            self::PENDING_VERIFICATION => 'Pending Verification',
            self::VERIFIED             => 'Verified',
            self::CONNECTION_ERROR     => 'Connection Error',
            self::SUSPENDED            => 'Suspended',
            self::DISCONNECTED         => 'Disconnected',
        };
    }

    public function badgeClass(): string
    {
        return match($this) {
            self::VERIFIED             => 'bg-emerald-500/20 text-emerald-400 ring-emerald-500/30',
            self::PENDING_VERIFICATION => 'bg-yellow-500/20 text-yellow-400 ring-yellow-500/30',
            self::CONNECTION_ERROR     => 'bg-red-500/20 text-red-400 ring-red-500/30',
            self::SUSPENDED            => 'bg-orange-500/20 text-orange-400 ring-orange-500/30',
            self::DISCONNECTED         => 'bg-slate-500/20 text-slate-400 ring-slate-500/30',
        };
    }

    public function dotClass(): string
    {
        return match($this) {
            self::VERIFIED             => 'bg-emerald-400',
            self::PENDING_VERIFICATION => 'bg-yellow-400',
            self::CONNECTION_ERROR     => 'bg-red-400',
            self::SUSPENDED            => 'bg-orange-400',
            self::DISCONNECTED         => 'bg-slate-500',
        };
    }

    public function isHealthy(): bool
    {
        return $this === self::VERIFIED;
    }

    public function isError(): bool
    {
        return in_array($this, [
            self::CONNECTION_ERROR,
            self::SUSPENDED,
        ], strict: true);
    }
}
