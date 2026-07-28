<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\AccountType;
use App\Repositories\TradingAccountRepository;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

final class StoreTradingAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // ── Core Fields ───────────────────────────────────────────────────
            'broker_identifier' => [
                'required',
                'string',
                'max:64',
                Rule::in(array_keys(config('brokers.map', []))),
            ],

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

            // ── Credential Fields ─────────────────────────────────────────────
            'credentials' => ['nullable', 'array'],

            'credentials.email' => [
                Rule::requiredIf(fn () => in_array($this->broker_identifier, ['pocket_option', 'quotex'])),
                'nullable', 'string', 'email', 'max:255'
            ],

            'credentials.password' => [
                Rule::requiredIf(fn () => in_array($this->broker_identifier, ['pocket_option', 'quotex'])),
                'nullable', 'string', 'min:6', 'max:255'
            ],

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
            'broker_identifier.required'      => 'Please select a broker.',
            'broker_identifier.in'            => 'The selected broker is not available.',
            'name.required'                   => 'Please give your account a name.',
            'name.min'                        => 'Account name must be at least 3 characters.',
            'name.max'                        => 'Account name must not exceed 120 characters.',
            'account_type.required'           => 'Please select an account type (Live or Demo).',
            'currency.required'               => 'Please select your account currency.',
            'currency.in'                     => 'Selected currency is not supported.',
            'credentials.email.email'         => 'Please enter a valid broker login email.',
            'credentials.password.min'        => 'Broker password must be at least 6 characters.',
            'risk_max_daily_loss.numeric'      => 'Max daily loss must be a valid number.',
            'risk_max_daily_loss.min'          => 'Max daily loss cannot be negative.',
            'risk_max_daily_trades.integer'    => 'Max daily trades must be a whole number.',
            'risk_max_daily_trades.min'        => 'Max daily trades cannot be negative.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('broker_identifier')) {
            $this->merge([
                'broker_identifier' => strtolower(trim($this->input('broker_identifier', ''))),
            ]);
        }

        if ($this->has('name')) {
            $this->merge([
                'name' => trim($this->input('name', '')),
            ]);
        }

        // Normalize checkbox to boolean
        if (!$this->has('risk_stop_on_breach')) {
            $this->merge(['risk_stop_on_breach' => false]);
        }
    }
}
