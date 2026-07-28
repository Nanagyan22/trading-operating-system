<?php

// app/Http/Requests/UpdateRiskSettingsRequest.php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRiskSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authorization is enforced at the repository layer via user_id scoping.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'trading_account_id' => [
                'required',
                'integer',
                Rule::exists('trading_accounts', 'id')
                    ->where('user_id', auth()->id()),
            ],

            'max_daily_loss' => [
                'required',
                'numeric',
                'min:0',
                'max:999999.99',
            ],

            'max_daily_trades' => [
                'required',
                'integer',
                'min:0',
                'max:10000',
            ],

            'stop_trading_on_breach' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'trading_account_id.exists' =>
                'The selected trading account does not belong to your account.',
            'max_daily_loss.min' =>
                'The maximum daily loss must be 0 (disabled) or a positive value.',
            'max_daily_trades.min' =>
                'The maximum daily trade count must be 0 (disabled) or a positive integer.',
        ];
    }

    /**
     * Prepare the data for validation.
     * Normalise the checkbox value from the HTML form.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'stop_trading_on_breach' => $this->boolean('stop_trading_on_breach'),
        ]);
    }
}
