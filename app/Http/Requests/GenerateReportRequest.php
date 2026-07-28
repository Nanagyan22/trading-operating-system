<?php

// app/Http/Requests/GenerateReportRequest.php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateReportRequest extends FormRequest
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
            'start_date' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:end_date',
            ],
            'end_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:start_date',
                'before_or_equal:' . today()->toDateString(),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start_date.required'          => 'A start date is required.',
            'start_date.date_format'       => 'Start date must be in YYYY-MM-DD format.',
            'start_date.before_or_equal'   => 'Start date must be before or equal to end date.',
            'end_date.required'            => 'An end date is required.',
            'end_date.date_format'         => 'End date must be in YYYY-MM-DD format.',
            'end_date.after_or_equal'      => 'End date must be after or equal to start date.',
            'end_date.before_or_equal'     => 'End date cannot be in the future.',
        ];
    }
}
