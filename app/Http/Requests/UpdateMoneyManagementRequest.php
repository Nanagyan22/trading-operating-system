<?php

// app/Http/Requests/UpdateMoneyManagementRequest.php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\StakingStrategy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateMoneyManagementRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authorization is enforced at the repository layer (user_id scoping).
        // Any authenticated user may submit this form.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $strategy = $this->input('strategy_type');

        return [
            'trading_account_id' => [
                'required',
                'integer',
                Rule::exists('trading_accounts', 'id')->where('user_id', auth()->id()),
            ],

            'strategy_type' => [
                'required',
                new Enum(StakingStrategy::class),
            ],

            'base_stake_amount' => [
                'required',
                'numeric',
                'min:0.01',
                'max:1000000',
            ],

            'max_stake_amount' => [
                'required',
                'numeric',
                'min:0.01',
                'max:1000000',
                'gte:base_stake_amount',
            ],

            // Required only when strategy is MARTINGALE
            'martingale_multiplier' => [
                Rule::requiredIf($strategy === StakingStrategy::MARTINGALE->value),
                'nullable',
                'numeric',
                'min:1.01',
                'max:10',
            ],

            // Required only when strategy is COMPOUND
            'compound_percentage' => [
                Rule::requiredIf($strategy === StakingStrategy::COMPOUND->value),
                'nullable',
                'numeric',
                'min:0.01',
                'max:100',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'trading_account_id.exists'        => 'The selected trading account does not belong to your account.',
            'max_stake_amount.gte'             => 'The maximum stake must be greater than or equal to the base stake.',
            'martingale_multiplier.required_if' => 'A multiplier is required when using the Martingale strategy.',
            'martingale_multiplier.min'         => 'The Martingale multiplier must be greater than 1.01 (e.g. 2.0 doubles the stake).',
            'compound_percentage.required_if'   => 'A percentage is required when using the Compound strategy.',
        ];
    }
}
