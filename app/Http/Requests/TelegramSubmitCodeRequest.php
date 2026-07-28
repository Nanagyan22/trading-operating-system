<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates Step 2 of the Telegram connection wizard: OTP code entry.
 */
final class TelegramSubmitCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'auth_code' => [
                'required',
                'string',
                'min:4',
                'max:10',
                'regex:/^\d+$/', // Numeric only — Telegram sends numeric OTPs
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'auth_code.required' => 'Please enter the authentication code sent to your Telegram app.',
            'auth_code.regex'    => 'The authentication code must contain digits only.',
            'auth_code.min'      => 'Authentication code is too short.',
            'auth_code.max'      => 'Authentication code is too long.',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Strip any spaces the user might have typed between digits (e.g., "1 2345")
        $raw = $this->input('auth_code', '');
        $this->merge([
            'auth_code' => preg_replace('/\D/', '', (string) $raw),
        ]);
    }
}
