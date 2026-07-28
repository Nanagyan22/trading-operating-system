<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Settings\UpdateSettingsRequest;
use App\Models\UserSetting;
use App\Repositories\UserSettingRepository;
use App\Services\UserProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(
        private readonly UserProfileService   $profileService,
        private readonly UserSettingRepository $settingRepository,
    ) {}

    public function index(Request $request): View
    {
        $user    = $request->user();
        $setting = $this->settingRepository->findByUserId($user->id);

        return view('settings.index', [
            'user'            => $user,
            'setting'         => $setting,
            'currencyOptions' => UserSetting::getCurrencyOptions(),
            'dateFormats'     => UserSetting::getDateFormatOptions(),
            'timeFormats'     => UserSetting::getTimeFormatOptions(),
        ]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $this->profileService->updateSettings($request->user()->id, $request->validated());
        return redirect()->route('settings.index')->with('success', 'Settings updated successfully.');
    }
}
