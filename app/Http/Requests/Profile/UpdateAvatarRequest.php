<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;

/**
 * UpdateAvatarRequest
 *
 * Validates avatar upload submissions.
 * Enforces file type and size restrictions.
 */
class UpdateAvatarRequest extends FormRequest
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
            'avatar' => [
                'required',
                'file',
                // Only allow safe image formats
                'mimes:jpeg,jpg,png,webp',
                // Maximum 2MB
                'max:2048',
                // Validate actual image dimensions
                'dimensions:min_width=50,min_height=50,max_width=5000,max_height=5000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'avatar.required'   => 'Please select an image to upload.',
            'avatar.mimes'      => 'Avatar must be a JPEG, PNG, or WebP image.',
            'avatar.max'        => 'Avatar must not exceed 2MB in size.',
            'avatar.dimensions' => 'Avatar must be between 50x50 and 5000x5000 pixels.',
        ];
    }
}
