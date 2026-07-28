<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * StoreSimulatorConfigRequest — Validates creation of a new simulator configuration.
 */
final class StoreSimulatorConfigRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trading_account_id' => [
                'required',
                'integer',
                'exists:trading_accounts,id',
            ],
            // All other fields have sensible defaults — not required on creation
            'win_rate_percentage' => ['nullable', 'integer', 'min:0', 'max:100'],
            'latency_ms'          => ['nullable', 'integer', 'min:0', 'max:5000'],
            'slippage_bps'        => ['nullable', 'integer', 'min:0', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'trading_account_id.required' => 'Please select a simulator trading account.',
            'trading_account_id.exists'   => 'The selected account does not exist.',
        ];
    }
}
