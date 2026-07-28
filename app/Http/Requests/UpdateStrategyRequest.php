<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateStrategyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId     = auth()->id();
        $strategyId = (int) $this->route('id');

        return [
            'name' => [
                'required',
                'string',
                'min:3',
                'max:120',
                Rule::unique('strategies', 'name')
                    ->where('user_id', $userId)
                    ->whereNull('deleted_at')
                    ->ignore($strategyId),
            ],
            'description' => [
                'nullable',
                'string',
                'max:500',
            ],
            'trading_account_id' => [
                'nullable',
                'integer',
                Rule::exists('trading_accounts', 'id')
                    ->where('user_id', $userId)
                    ->whereNull('deleted_at'),
            ],
            'telegram_session_id' => [
                'nullable',
                'integer',
                Rule::exists('telegram_sessions', 'id')
                    ->where('user_id', $userId)
                    ->whereNull('deleted_at'),
            ],
            'is_active' => [
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique'                => 'You already have a strategy with this name.',
            'trading_account_id.exists'  => 'Selected broker account not found or does not belong to you.',
            'telegram_session_id.exists' => 'Selected Telegram session not found or does not belong to you.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active', false),
        ]);
    }
}
