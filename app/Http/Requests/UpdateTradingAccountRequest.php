<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\AccountType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

final class UpdateTradingAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'min:3',
                'max:120',
            ],

            'account_type' => [
                'required',
                new Enum(AccountType::class),
            ],

            'currency' => [
                'required',
                'string',
                'size:3',
                Rule::in(['USD', 'EUR', 'GBP', 'BTC', 'ETH']),
            ],

            'notes' => [
                'nullable',
                'string',
                'max:500',
            ],

            // Credentials can be updated
            'credentials' => ['nullable', 'array'],

            'credentials.email'      => ['nullable', 'string', 'email', 'max:255'],
            'credentials.password'   => ['nullable', 'string', 'min:6', 'max:255'],
            'credentials.api_key'    => ['nullable', 'string', 'max:500'],
            'credentials.api_secret' => ['nullable', 'string', 'max:500'],
            'credentials.ssid'       => ['nullable', 'string', 'max:1000'],
            'credentials.account_id' => ['nullable', 'string', 'max:100'],

            // ── Risk Management Fields ────────────────────────────────────────
            'risk_max_daily_loss'       => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'risk_max_daily_trades'     => ['nullable', 'integer', 'min:0', 'max:1000'],
            'risk_stop_on_breach'       => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'                   => 'Account name is required.',
            'name.min'                        => 'Account name must be at least 3 characters.',
            'currency.in'                     => 'Selected currency is not supported.',
            'risk_max_daily_loss.numeric'      => 'Max daily loss must be a valid number.',
            'risk_max_daily_loss.min'          => 'Max daily loss cannot be negative.',
            'risk_max_daily_trades.integer'    => 'Max daily trades must be a whole number.',
            'risk_max_daily_trades.min'        => 'Max daily trades cannot be negative.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('name')) {
            $this->merge(['name' => trim($this->input('name', ''))]);
        }

        if (!$this->has('risk_stop_on_breach')) {
            $this->merge(['risk_stop_on_breach' => false]);
        }
    }
}
