<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * ResetDemoBalanceRequest — Validates the demo balance reset action.
 */
final class ResetDemoBalanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'new_balance' => [
                'required',
                'numeric',
                'min:100',
                'max:1000000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'new_balance.required' => 'Please enter a balance amount.',
            'new_balance.min'      => 'Demo balance must be at least $100.',
            'new_balance.max'      => 'Demo balance cannot exceed $1,000,000.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('new_balance')) {
            // Strip any currency symbols or commas the user might type
            $raw = preg_replace('/[^0-9.]/', '', (string) $this->input('new_balance', '0'));
            $this->merge(['new_balance' => $raw]);
        }
    }
}
