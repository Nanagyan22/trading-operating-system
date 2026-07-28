<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * UpdateSettingsRequest
 *
 * Validates settings update form submissions.
 */
class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'currency' => [
                'required',
                'string',
                Rule::in(array_keys(\App\Models\UserSetting::getCurrencyOptions())),
            ],
            'date_format' => [
                'required',
                'string',
                Rule::in(array_keys(\App\Models\UserSetting::getDateFormatOptions())),
            ],
            'time_format' => [
                'required',
                'string',
                Rule::in(array_keys(\App\Models\UserSetting::getTimeFormatOptions())),
            ],
            'number_format' => [
                'required',
                'string',
                Rule::in(['comma', 'dot']),
            ],
            'email_notifications'  => ['nullable', 'boolean'],
            'sms_notifications'    => ['nullable', 'boolean'],
            'trade_notifications'  => ['nullable', 'boolean'],
            'signal_notifications' => ['nullable', 'boolean'],
            'risk_notifications'   => ['nullable', 'boolean'],
            'daily_report_email'   => ['nullable', 'boolean'],
            'weekly_report_email'  => ['nullable', 'boolean'],
        ];
    }

    /**
     * Prepare the data for validation.
     * Convert checkbox values to booleans (unchecked checkboxes are not submitted).
     */
    protected function prepareForValidation(): void
    {
        $booleanFields = [
            'email_notifications',
            'sms_notifications',
            'trade_notifications',
            'signal_notifications',
            'risk_notifications',
            'daily_report_email',
            'weekly_report_email',
        ];

        $data = [];
        foreach ($booleanFields as $field) {
            $data[$field] = $this->has($field) ? (bool) $this->input($field) : false;
        }

        $this->merge($data);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'currency.in'     => 'Please select a valid currency.',
            'date_format.in'  => 'Please select a valid date format.',
            'time_format.in'  => 'Please select a valid time format.',
            'number_format.in'=> 'Please select a valid number format.',
        ];
    }
}
