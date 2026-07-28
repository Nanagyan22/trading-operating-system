<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Models\UserProfile;
use App\Models\UserSetting;
use App\Repositories\UserProfileRepository;
use App\Repositories\UserSettingRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * UserProfileService
 *
 * Contains all business logic for user profile and settings management.
 * Controllers delegate to this service. This service delegates to repositories.
 *
 * Responsibilities:
 * - Profile update coordination
 * - Avatar processing (resize, store, delete old)
 * - Password change with current password verification
 * - Settings update with currency symbol resolution
 */
class UserProfileService
{
    public function __construct(
        private readonly UserProfileRepository $profileRepository,
        private readonly UserSettingRepository $settingRepository,
    ) {}

    // =========================================================================
    // PROFILE OPERATIONS
    // =========================================================================

    /**
     * Update a user's profile information.
     *
     * @param array<string, mixed> $data
     */
    public function updateProfile(int $userId, array $data): UserProfile
    {
        // Only allow safe fields through to the repository
        $allowedFields = ['display_name', 'phone', 'country', 'timezone', 'bio'];
        $filteredData  = array_intersect_key($data, array_flip($allowedFields));

        return $this->profileRepository->updateByUserId($userId, $filteredData);
    }

    /**
     * Process and store a new avatar upload.
     *
     * Validates, resizes to 200x200, converts to JPEG,
     * stores in public disk, and updates the profile.
     *
     * @throws \RuntimeException If image processing fails
     */
    public function updateAvatar(int $userId, UploadedFile $file): UserProfile
    {
        // Generate a unique safe filename — never use original filename
        $filename = 'avatars/' . $userId . '_' . uniqid('av_', true) . '.jpg';

        try {
            // Read the uploaded image content
            $imageContent = file_get_contents($file->getRealPath());

            if ($imageContent === false) {
                throw new \RuntimeException('Could not read uploaded file.');
            }

            // Create GD image from the uploaded file
            $sourceImage = $this->createImageFromUpload($file);

            if (!$sourceImage) {
                throw new \RuntimeException('Could not process image. Please upload a valid JPEG, PNG, or WebP file.');
            }

            // Get source dimensions
            $sourceWidth  = imagesx($sourceImage);
            $sourceHeight = imagesy($sourceImage);

            // Create a 200x200 true color canvas
            $targetImage = imagecreatetruecolor(200, 200);

            if (!$targetImage) {
                imagedestroy($sourceImage);
                throw new \RuntimeException('Could not create image canvas.');
            }

            // Calculate crop to maintain aspect ratio (center crop)
            $sourceRatio = $sourceWidth / $sourceHeight;

            if ($sourceRatio > 1) {
                // Landscape — crop sides
                $cropHeight = $sourceHeight;
                $cropWidth  = $sourceHeight;
                $cropX      = (int)(($sourceWidth - $cropWidth) / 2);
                $cropY      = 0;
            } elseif ($sourceRatio < 1) {
                // Portrait — crop top/bottom
                $cropWidth  = $sourceWidth;
                $cropHeight = $sourceWidth;
                $cropX      = 0;
                $cropY      = (int)(($sourceHeight - $cropHeight) / 2);
            } else {
                // Square — no crop needed
                $cropWidth  = $sourceWidth;
                $cropHeight = $sourceHeight;
                $cropX      = 0;
                $cropY      = 0;
            }

            // Resample onto the 200x200 canvas
            $resampled = imagecopyresampled(
                $targetImage, $sourceImage,
                0, 0,
                $cropX, $cropY,
                200, 200,
                $cropWidth, $cropHeight
            );

            if (!$resampled) {
                imagedestroy($sourceImage);
                imagedestroy($targetImage);
                throw new \RuntimeException('Could not resize image.');
            }

            // Capture JPEG output to a buffer
            ob_start();
            imagejpeg($targetImage, null, 90);
            $jpegData = ob_get_clean();

            // Clean up GD resources
            imagedestroy($sourceImage);
            imagedestroy($targetImage);

            if (!$jpegData) {
                throw new \RuntimeException('Could not encode image as JPEG.');
            }

            // Store in the public disk
            Storage::disk('public')->put($filename, $jpegData);

        } catch (\Throwable $e) {
            Log::error('UserProfileService: Avatar upload failed', [
                'user_id' => $userId,
                'error'   => $e->getMessage(),
            ]);
            throw new \RuntimeException('Avatar upload failed: ' . $e->getMessage());
        }

        return $this->profileRepository->updateAvatar($userId, $filename);
    }

    /**
     * Remove a user's avatar and reset to default.
     */
    public function removeAvatar(int $userId): UserProfile
    {
        return $this->profileRepository->removeAvatar($userId);
    }

    // =========================================================================
    // PASSWORD OPERATIONS
    // =========================================================================

    /**
     * Change a user's password after verifying their current password.
     *
     * @throws \Illuminate\Validation\ValidationException If current password is wrong
     */
    public function changePassword(User $user, string $currentPassword, string $newPassword): void
    {
        // Verify the current password is correct before allowing any change
        if (!Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['The current password you entered is incorrect.'],
            ]);
        }

        $user->update([
            'password' => Hash::make($newPassword),
        ]);

        Log::info('UserProfileService: Password changed successfully', [
            'user_id' => $user->id,
        ]);
    }

    // =========================================================================
    // SETTINGS OPERATIONS
    // =========================================================================

    /**
     * Update a user's platform settings.
     * Automatically resolves the currency symbol from the currency code.
     *
     * @param array<string, mixed> $data
     */
    public function updateSettings(int $userId, array $data): UserSetting
    {
        // Resolve currency symbol from currency code
        if (!empty($data['currency'])) {
            $data['currency_symbol'] = UserSetting::symbolForCurrency($data['currency']);
        }

        // Only allow safe fields through
        $allowedFields = [
            'currency',
            'currency_symbol',
            'date_format',
            'time_format',
            'number_format',
            'email_notifications',
            'sms_notifications',
            'trade_notifications',
            'signal_notifications',
            'risk_notifications',
            'daily_report_email',
            'weekly_report_email',
        ];

        $filteredData = array_intersect_key($data, array_flip($allowedFields));

        return $this->settingRepository->updateByUserId($userId, $filteredData);
    }

    // =========================================================================
    // PRIVATE HELPERS
    // =========================================================================

    /**
     * Create a GD image resource from an uploaded file.
     * Supports JPEG, PNG, and WebP formats.
     *
     * @return \GdImage|false
     */
    private function createImageFromUpload(UploadedFile $file): \GdImage|false
    {
        $mimeType = $file->getMimeType();
        $path     = $file->getRealPath();

        return match ($mimeType) {
            'image/jpeg' => imagecreatefromjpeg($path),
            'image/png'  => imagecreatefrompng($path),
            'image/webp' => imagecreatefromwebp($path),
            default      => false,
        };
    }
}
