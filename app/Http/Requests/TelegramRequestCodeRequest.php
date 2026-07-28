<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates Step 1 of the Telegram connection wizard: phone number entry.
 */
final class TelegramRequestCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone_number' => [
                'required',
                'string',
                'min:7',
                'max:20',
                // E.164 format: +countrycode + number, digits and + only
                'regex:/^\+[1-9]\d{6,18}$/',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'phone_number.required' => 'Please enter your Telegram phone number.',
            'phone_number.regex'    => 'Please enter a valid phone number in international format (e.g., +447911123456).',
            'phone_number.min'      => 'Phone number is too short. Include your country code (e.g., +1 for USA).',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Normalize: remove all spaces and dashes, keep only + and digits
        $raw = $this->input('phone_number', '');
        $this->merge([
            'phone_number' => preg_replace('/[^\d+]/', '', (string) $raw),
        ]);
    }
}
