<?php

// app/Models/StakeRecommendation.php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StakeRecommendation extends Model
{
    protected $table = 'stake_recommendations';

    protected $fillable = [
        'user_id',
        'current_stake',
        'recommended_stake',
        'action',
        'confidence_score',
        'reasons',
        'is_applied',
    ];

    protected $casts = [
        // GUARDRAIL: monetary columns
        'current_stake'     => 'decimal:2',
        'recommended_stake' => 'decimal:2',

        // Python's structured analysis object → PHP array
        'reasons'           => 'array',

        'confidence_score'  => 'integer',
        'is_applied'        => 'boolean',
        'created_at'        => 'datetime',
        'updated_at'        => 'datetime',
    ];

    // =========================================================================
    // Relationships
    // =========================================================================

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    /**
     * Tailwind CSS colour classes for the action badge.
     * Used directly in Blade to avoid repeated conditional logic.
     *
     * @return array{bg: string, text: string, ring: string, dot: string}
     */
    public function badgeColor(): array
    {
        return match ($this->action) {
            'increase' => [
                'bg'   => 'bg-emerald-500/20',
                'text' => 'text-emerald-400',
                'ring' => 'ring-emerald-500/30',
                'dot'  => 'bg-emerald-500',
                'icon' => '📈',
            ],
            'maintain' => [
                'bg'   => 'bg-yellow-500/20',
                'text' => 'text-yellow-400',
                'ring' => 'ring-yellow-500/30',
                'dot'  => 'bg-yellow-500',
                'icon' => '➡️',
            ],
            'reduce' => [
                'bg'   => 'bg-red-500/20',
                'text' => 'text-red-400',
                'ring' => 'ring-red-500/30',
                'dot'  => 'bg-red-500',
                'icon' => '📉',
            ],
            default => [
                'bg'   => 'bg-gray-500/20',
                'text' => 'text-gray-400',
                'ring' => 'ring-gray-500/30',
                'dot'  => 'bg-gray-500',
                'icon' => '❓',
            ],
        };
    }

    /**
     * Human-readable confidence tier label.
     */
    public function confidenceTier(): string
    {
        return match (true) {
            $this->confidence_score >= 80 => 'High Confidence',
            $this->confidence_score >= 55 => 'Moderate Confidence',
            default                       => 'Low Confidence',
        };
    }

    /**
     * Confidence tier colour for the gauge arc.
     *
     * @return array{stroke: string, text: string}
     */
    public function confidenceColor(): array
    {
        return match (true) {
            $this->confidence_score >= 80 => [
                'stroke' => 'rgba(16,185,129,1)',   // emerald-500
                'text'   => 'text-emerald-400',
            ],
            $this->confidence_score >= 55 => [
                'stroke' => 'rgba(234,179,8,1)',     // yellow-500
                'text'   => 'text-yellow-400',
            ],
            default => [
                'stroke' => 'rgba(239,68,68,1)',     // red-500
                'text'   => 'text-red-400',
            ],
        };
    }
}
