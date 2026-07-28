<?php

// app/Http/Requests/StoreGoalRequest.php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'target_amount' => [
                'required',
                'numeric',
                'min:1',
                'max:100000000',
            ],
            'target_date' => [
                'nullable',
                'date',
                'after:today',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'target_amount.required' => 'A target balance amount is required.',
            'target_amount.min'      => 'Target amount must be at least $1.',
            'target_date.after'      => 'The target date must be a future date.',
        ];
    }
}
