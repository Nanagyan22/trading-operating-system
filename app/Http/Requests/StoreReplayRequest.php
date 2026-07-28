<?php

// app/Http/Requests/StoreReplayRequest.php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReplayRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Ownership is enforced at the repository layer via user_id scoping
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // GUARDRAIL: field name is `asset`
            'asset' => [
                'required',
                'string',
                'max:50',
            ],

            'start_date' => [
                'required',
                'date',
                'before:end_date',
                'after:1990-01-01',         // Sane lower bound
                'before_or_equal:today',    // Cannot backtest the future
            ],

            'end_date' => [
                'required',
                'date',
                'after:start_date',
                'before_or_equal:today',
            ],

            'initial_balance' => [
                'required',
                'numeric',
                'min:1',
                'max:10000000',
            ],

            'strategy_id' => [
                'nullable',
                'integer',
                // Strategy must belong to the authenticated user
                Rule::exists('strategies', 'id')->where('user_id', auth()->id()),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start_date.before'          => 'The start date must be before the end date.',
            'start_date.before_or_equal' => 'You cannot backtest a future date range.',
            'end_date.after'             => 'The end date must be after the start date.',
            'end_date.before_or_equal'   => 'The end date cannot be in the future.',
            'strategy_id.exists'         => 'The selected strategy does not belong to your account.',
            'initial_balance.min'        => 'The initial balance must be at least $1.',
        ];
    }
}
