<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Profile\ChangePasswordRequest;
use App\Http\Requests\Profile\UpdateAvatarRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Models\UserProfile;
use App\Repositories\UserProfileRepository;
use App\Services\UserProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly UserProfileService    $profileService,
        private readonly UserProfileRepository $profileRepository,
    ) {}

    public function show(Request $request): View
    {
        $user    = $request->user();
        $profile = $this->profileRepository->findByUserId($user->id);
        $setting = $user->setting;

        return view('profile.show', [
            'user'             => $user,
            'profile'          => $profile,
            'setting'          => $setting,
            'timezoneOptions'  => UserProfile::getTimezoneOptions(),
            'countryOptions'   => UserProfile::getCountryOptions(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $this->profileService->updateProfile($request->user()->id, $request->validated());
        return redirect()->route('profile.show')->with('success', 'Profile updated successfully.');
    }

    public function updateAvatar(UpdateAvatarRequest $request): RedirectResponse
    {
        try {
            $this->profileService->updateAvatar($request->user()->id, $request->file('avatar'));
            return redirect()->route('profile.show')->with('success', 'Avatar updated successfully.');
        } catch (\RuntimeException $e) {
            return redirect()->route('profile.show')->with('error', $e->getMessage());
        }
    }

    public function removeAvatar(Request $request): RedirectResponse
    {
        $this->profileService->removeAvatar($request->user()->id);
        return redirect()->route('profile.show')->with('success', 'Avatar removed successfully.');
    }

    public function changePassword(ChangePasswordRequest $request): RedirectResponse
    {
        try {
            $this->profileService->changePassword($request->user(), $request->validated('current_password'), $request->validated('password'));
            return redirect()->route('profile.show')->with('success', 'Password changed successfully. Please use your new password next time you log in.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->route('profile.show')->withErrors($e->errors())->withInput();
        }
    }
}
