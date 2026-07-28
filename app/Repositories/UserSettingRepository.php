<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\UserSetting;

/**
 * UserSettingRepository
 *
 * Handles all database operations for user settings.
 * Controllers and services never query UserSetting directly.
 *
 * All methods are scoped to a specific user_id to enforce
 * strict data isolation between users.
 */
class UserSettingRepository
{
    /**
     * Find settings by user ID.
     */
    public function findByUserId(int $userId): ?UserSetting
    {
        return UserSetting::where('user_id', $userId)->first();
    }

    /**
     * Find settings by user ID or throw an exception.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function findByUserIdOrFail(int $userId): UserSetting
    {
        return UserSetting::where('user_id', $userId)->firstOrFail();
    }

    /**
     * Update settings for a specific user.
     * Only updates the fields provided in $data.
     *
     * @param array<string, mixed> $data
     */
    public function updateByUserId(int $userId, array $data): UserSetting
    {
        $setting = $this->findByUserId($userId);

        if (!$setting) {
            // Safety net: create settings if Observer missed it
            $setting = UserSetting::create(array_merge(['user_id' => $userId], $data));
        } else {
            $setting->update($data);
        }

        return $setting->fresh();
    }

    /**
     * Get a specific setting value for a user.
     *
     * @param mixed $default
     * @return mixed
     */
    public function getValue(int $userId, string $key, mixed $default = null): mixed
    {
        $setting = $this->findByUserId($userId);

        if (!$setting) {
            return $default;
        }

        return $setting->{$key} ?? $default;
    }
}
