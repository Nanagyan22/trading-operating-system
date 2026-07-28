<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\UserProfile;
use Illuminate\Support\Facades\Storage;

/**
 * UserProfileRepository
 *
 * Handles all database operations for user profiles.
 * Controllers and services never query UserProfile directly.
 *
 * All methods are scoped to a specific user_id to enforce
 * strict data isolation between users.
 */
class UserProfileRepository
{
    /**
     * Find a profile by user ID.
     * Returns null if no profile exists (should not happen due to Observer).
     */
    public function findByUserId(int $userId): ?UserProfile
    {
        return UserProfile::where('user_id', $userId)->first();
    }

    /**
     * Find a profile by user ID or throw an exception.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function findByUserIdOrFail(int $userId): UserProfile
    {
        return UserProfile::where('user_id', $userId)->firstOrFail();
    }

    /**
     * Update profile fields for a specific user.
     * Only updates the fields provided in $data.
     *
     * @param array<string, mixed> $data
     */
    public function updateByUserId(int $userId, array $data): UserProfile
    {
        $profile = $this->findByUserId($userId);

        if (!$profile) {
            // Safety net: create profile if Observer missed it
            $profile = UserProfile::create(array_merge(['user_id' => $userId], $data));
        } else {
            $profile->update($data);
        }

        return $profile->fresh();
    }

    /**
     * Update the avatar path for a user.
     * Deletes the old avatar file from storage before updating.
     */
    public function updateAvatar(int $userId, string $newAvatarPath): UserProfile
    {
        $profile = $this->findByUserIdOrFail($userId);

        // Delete old avatar from storage if it exists
        if ($profile->avatar_path && Storage::disk('public')->exists($profile->avatar_path)) {
            Storage::disk('public')->delete($profile->avatar_path);
        }

        $profile->update(['avatar_path' => $newAvatarPath]);

        return $profile->fresh();
    }

    /**
     * Remove the avatar for a user (reset to default).
     */
    public function removeAvatar(int $userId): UserProfile
    {
        $profile = $this->findByUserIdOrFail($userId);

        if ($profile->avatar_path && Storage::disk('public')->exists($profile->avatar_path)) {
            Storage::disk('public')->delete($profile->avatar_path);
        }

        $profile->update(['avatar_path' => null]);

        return $profile->fresh();
    }
}
