<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateTelegramChannelRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'channel_title' => ['required', 'string', 'max:255'],
            'channel_id'    => ['required', 'string', 'max:255'],
        ];
    }
}
