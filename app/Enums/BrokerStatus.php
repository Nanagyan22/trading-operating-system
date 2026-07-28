<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * BrokerStatus — Represents the live state of a broker connection.
 */
enum BrokerStatus: string
{
    case CONNECTED      = 'connected';
    case DISCONNECTED   = 'disconnected';
    case CONNECTING     = 'connecting';
    case ERROR          = 'error';
    case RATE_LIMITED   = 'rate_limited';
    case AUTHENTICATED  = 'authenticated';

    public function label(): string
    {
        return match($this) {
            self::CONNECTED     => 'Connected',
            self::DISCONNECTED  => 'Disconnected',
            self::CONNECTING    => 'Connecting...',
            self::ERROR         => 'Error',
            self::RATE_LIMITED  => 'Rate Limited',
            self::AUTHENTICATED => 'Authenticated',
        };
    }

    public function badgeClass(): string
    {
        return match($this) {
            self::CONNECTED, self::AUTHENTICATED => 'bg-green-500/20 text-green-400 ring-green-500/30',
            self::CONNECTING                      => 'bg-yellow-500/20 text-yellow-400 ring-yellow-500/30',
            self::DISCONNECTED                    => 'bg-slate-500/20 text-slate-400 ring-slate-500/30',
            self::ERROR, self::RATE_LIMITED       => 'bg-red-500/20 text-red-400 ring-red-500/30',
        };
    }

    public function isHealthy(): bool
    {
        return in_array($this, [self::CONNECTED, self::AUTHENTICATED], strict: true);
    }
}
