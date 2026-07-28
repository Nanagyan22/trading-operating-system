<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiRecommendation extends Model
{
    protected $table = 'ai_recommendations';

    protected $fillable = [
        'user_id',
        'asset',
        'recommendation_type',
        'recommendation_text',
        'confidence_score',
        'analyzed_trade_count',
        'win_rate',
        'avg_profit_loss',
        'max_drawdown',
        'volatility_score',
        'metadata',
        'is_active',
        'is_applied',
        'expires_at',
    ];

    /**
     * The attributes that should be cast.
     * metadata => 'array' is critical so Laravel auto-parses the JSON payload.
     */
    protected $casts = [
        'confidence_score'     => 'float',
        'analyzed_trade_count' => 'integer',
        'win_rate'             => 'float',
        'avg_profit_loss'      => 'float',
        'max_drawdown'         => 'float',
        'volatility_score'     => 'float',
        'metadata'             => 'array',
        'is_active'            => 'boolean',
        'is_applied'           => 'boolean',
        'expires_at'           => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // =========================================================================
    // UI Helper Methods for Blade
    // =========================================================================

    public function confidenceTier(): string
    {
        $score = $this->confidence_score;
        if ($score >= 0.80) return 'High Confidence';
        if ($score >= 0.60) return 'Medium Confidence';
        return 'Low Confidence';
    }

    public function confidenceColor(): array
    {
        $score = $this->confidence_score;
        if ($score >= 0.80) return ['stroke' => '#10B981', 'text' => 'text-emerald-400'];
        if ($score >= 0.60) return ['stroke' => '#F59E0B', 'text' => 'text-yellow-400'];
        return ['stroke' => '#EF4444', 'text' => 'text-red-400'];
    }

    public function badgeColor(): array
    {
        $payload = $this->metadata['action_payload'] ?? null;

        if ($payload && isset($payload['new_stake'])) {
            $current = $this->metadata['base_stake'] ?? 0;
            if ($payload['new_stake'] > $current) {
                return ['bg' => 'bg-emerald-500/20', 'text' => 'text-emerald-400', 'ring' => 'ring-emerald-500/30', 'icon' => '📈', 'action' => 'increase'];
            } elseif ($payload['new_stake'] < $current) {
                return ['bg' => 'bg-red-500/20', 'text' => 'text-red-400', 'ring' => 'ring-red-500/30', 'icon' => '📉', 'action' => 'reduce'];
            }
        }

        return ['bg' => 'bg-indigo-500/20', 'text' => 'text-indigo-400', 'ring' => 'ring-indigo-500/30', 'icon' => '💡', 'action' => 'insight'];
    }
}
