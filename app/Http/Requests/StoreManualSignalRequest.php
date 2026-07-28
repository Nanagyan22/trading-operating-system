<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\TradeDirection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * StoreManualSignalRequest — Validates manual signal dispatch from the dashboard.
 *
 * UPGRADED (Phase C):
 * Supports batching MULTIPLE trades in one submission via the trades[] array.
 * Each trade can carry its own scheduled execution time. A shared interval
 * can automatically space unscheduled trades apart.
 *
 * Pipeline: DB insert → Redis publish → Smart Trading Engine execution.
 */
final class StoreManualSignalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Auth middleware handles this at route level
    }

    public function rules(): array
    {
        $supportedAssets = [
            'EURUSD', 'GBPUSD', 'USDJPY', 'AUDUSD', 'USDCAD',
            'EURJPY', 'GBPJPY', 'EURGBP', 'BTCUSDT', 'ETHUSD',
            'XAUUSD', 'USDCHF', 'NZDUSD',
        ];

        $supportedDurations = [30, 60, 120, 180, 300, 600];

        return [
            // ── The Trade Queue (1 to 10 trades per dispatch) ──
            'trades'                    => ['required', 'array', 'min:1', 'max:10'],
            'trades.*.asset'            => ['required', 'string', Rule::in($supportedAssets)],
            'trades.*.direction'        => ['required', new Enum(TradeDirection::class)],
            'trades.*.duration_seconds' => ['required', 'integer', Rule::in($supportedDurations)],
            'trades.*.scheduled_at'     => ['nullable', 'date'],

            // ── Shared Execution Settings ──
            'interval_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],

            'entry_price' => ['nullable', 'numeric', 'min:0.00001', 'max:9999999'],

            'suggested_stake' => ['nullable', 'numeric', 'min:1', 'max:100000'],

            'confidence_score' => ['nullable', 'numeric', 'min:0', 'max:1'],

            'strategy_identifier' => [
                'nullable',
                'string',
                Rule::in(array_keys(config('strategies.map', []))),
            ],

            'broker_identifier' => [
                'nullable',
                'string',
                Rule::in(array_keys(config('brokers.map', []))),
            ],

            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'trades.required'                    => 'Add at least one trade to the dispatch queue.',
            'trades.max'                         => 'You can dispatch a maximum of 10 trades at once.',
            'trades.*.asset.required'            => 'Every trade needs an asset.',
            'trades.*.asset.in'                  => 'One of the selected assets is not supported.',
            'trades.*.direction.required'        => 'Every trade needs a direction (Buy or Sell).',
            'trades.*.duration_seconds.required' => 'Every trade needs a duration.',
            'trades.*.duration_seconds.in'       => 'One of the selected durations is not supported.',
            'suggested_stake.min'                => 'Stake must be at least $1.00.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $trades = $this->input('trades', []);

        if (is_array($trades)) {
            foreach ($trades as $key => $trade) {
                if (isset($trade['asset'])) {
                    $trades[$key]['asset'] = strtoupper(trim($trade['asset']));
                }
                if (isset($trade['direction'])) {
                    $trades[$key]['direction'] = strtolower(trim($trade['direction']));
                }
            }
            $this->merge(['trades' => $trades]);
        }
    }
}
