<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * UpdateSimulatorRequest — Validates simulator configuration updates.
 *
 * Validates slider values from the UI and enforces safe ranges.
 * Python relies on these values being within expected bounds — do not
 * relax the validation constraints without updating the Python consumer.
 */
final class UpdateSimulatorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // ── Core Behaviour ────────────────────────────────────────────────
            'win_rate_percentage' => [
                'required',
                'integer',
                'min:0',
                'max:100',
            ],

            'latency_ms' => [
                'required',
                'integer',
                'min:0',
                'max:5000',
            ],

            'slippage_bps' => [
                'required',
                'integer',
                'min:0',
                'max:500',
            ],

            'variance_percentage' => [
                'required',
                'integer',
                'min:0',
                'max:20',
            ],

            // ── Optional Payout Override ──────────────────────────────────────
            'payout_percentage_override' => [
                'nullable',
                'integer',
                'min:50',
                'max:95',
            ],

            // ── Trade Limits ──────────────────────────────────────────────────
            'max_concurrent_trades' => [
                'required',
                'integer',
                'min:0',
                'max:50',
            ],

            'min_stake' => [
                'required',
                'numeric',
                'min:0.01',
                'max:100',
            ],

            'max_stake' => [
                'required',
                'numeric',
                'min:1',
                'max:100000',
                'gte:min_stake',
            ],

            // ── Toggles ───────────────────────────────────────────────────────
            'is_active' => [
                'sometimes',
                'boolean',
            ],

            'auto_execute_signals' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'win_rate_percentage.min'       => 'Win rate must be between 0% and 100%.',
            'win_rate_percentage.max'       => 'Win rate must be between 0% and 100%.',
            'latency_ms.max'                => 'Latency cannot exceed 5000ms (5 seconds).',
            'slippage_bps.max'              => 'Slippage cannot exceed 500 basis points (5%).',
            'variance_percentage.max'       => 'Variance cannot exceed 20%.',
            'payout_percentage_override.min'=> 'Payout override must be at least 50%.',
            'payout_percentage_override.max'=> 'Payout override cannot exceed 95%.',
            'max_stake.gte'                 => 'Maximum stake must be greater than or equal to the minimum stake.',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Normalize checkbox booleans from form submission
        $this->merge([
            'is_active'            => $this->boolean('is_active'),
            'auto_execute_signals' => $this->boolean('auto_execute_signals'),
        ]);

        // Convert empty payout override string to null
        if ($this->input('payout_percentage_override') === '') {
            $this->merge(['payout_percentage_override' => null]);
        }
    }
}
