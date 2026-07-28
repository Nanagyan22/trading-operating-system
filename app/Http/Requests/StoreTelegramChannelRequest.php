<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreTelegramChannelRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'channel_title' => ['required', 'string', 'max:255'],
            'channel_id'    => ['required', 'string', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('channel_id')) {
            // Clean up URLs to just usernames if possible
            $id = trim($this->channel_id);
            $id = preg_replace('/^https?:\/\/(t\.me|telegram\.me)\//i', '@', $id);
            $this->merge(['channel_id' => $id]);
        }
    }
}
