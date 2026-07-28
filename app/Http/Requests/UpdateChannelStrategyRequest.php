<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates updating the strategy assigned to a monitored Telegram channel.
 */
final class UpdateChannelStrategyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'strategy_identifier' => [
                'nullable',
                'string',
                Rule::in(array_keys(config('strategies.map', []))),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'strategy_identifier.in' => 'The selected strategy is not available.',
        ];
    }
}
