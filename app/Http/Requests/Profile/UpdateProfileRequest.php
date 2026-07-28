<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * UpdateProfileRequest
 *
 * Validates profile update form submissions.
 */
class UpdateProfileRequest extends FormRequest
{
    /**
     * All authenticated users may update their own profile.
     */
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
            'display_name' => [
                'nullable',
                'string',
                'max:100',
            ],
            'phone' => [
                'nullable',
                'string',
                'max:30',
                // Allow international phone formats
                'regex:/^[\+]?[(]?[0-9]{1,4}[)]?[-\s\.]?[(]?[0-9]{1,3}[)]?[-\s\.]?[0-9]{3,4}[-\s\.]?[0-9]{3,6}$/',
            ],
            'country' => [
                'nullable',
                'string',
                'max:100',
                Rule::in(array_keys(\App\Models\UserProfile::getCountryOptions())),
            ],
            'timezone' => [
                'required',
                'string',
                'timezone:all',
            ],
            'bio' => [
                'nullable',
                'string',
                'max:500',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex'        => 'Please enter a valid international phone number.',
            'country.in'         => 'Please select a valid country.',
            'timezone.timezone'  => 'Please select a valid timezone.',
            'bio.max'            => 'Bio must not exceed 500 characters.',
        ];
    }
}
