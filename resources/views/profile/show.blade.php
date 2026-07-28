@extends('layouts.app')

@section('title', 'My Profile')
@section('page-title', 'My Profile')
@section('page-subtitle', 'Manage your personal information and account security')

@section('content')
<div
    class="max-w-4xl mx-auto space-y-6"
    x-data="{
        activeTab: 'profile',
        avatarPreview: null,
        charCount: {{ strlen($profile?->bio ?? '') }},
    }"
>

    {{-- ================================================================
         TAB NAVIGATION (Glassmorphism)
         ================================================================ --}}
    <div class="flex items-center gap-1 bg-[#1f2937]/40 backdrop-blur-md border border-[#374151]/60 rounded-xl p-1 w-fit shadow-lg">
        <button
            @click="activeTab = 'profile'"
            :class="activeTab === 'profile'
                ? 'bg-[#0ea5e9] text-white shadow-md'
                : 'text-[#0284c7] hover:text-[#0ea5e9] hover:bg-[#111827]/40'"
            class="px-4 py-2 rounded-lg text-sm font-bold transition-all duration-200"
        >
            Personal Info
        </button>
        <button
            @click="activeTab = 'security'"
            :class="activeTab === 'security'
                ? 'bg-[#0ea5e9] text-white shadow-md'
                : 'text-[#0284c7] hover:text-[#0ea5e9] hover:bg-[#111827]/40'"
            class="px-4 py-2 rounded-lg text-sm font-bold transition-all duration-200"
        >
            Security
        </button>
    </div>

    {{-- ================================================================
         TAB: PERSONAL INFO
         ================================================================ --}}
    <div x-show="activeTab === 'profile'" x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0">

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            {{-- Avatar Column --}}
            <div class="space-y-6">

                {{-- Current Avatar Card --}}
                <div class="rounded-xl border border-[#374151]/60 bg-[#1f2937]/40 backdrop-blur-md shadow-xl overflow-hidden relative p-6 flex flex-col items-center text-center space-y-4">
                    <div class="absolute top-0 left-0 w-full h-1 bg-[#0ea5e9]"></div>

                    <div class="relative group mt-2">
                        <x-avatar :user="$user" size="xl" />
                        <div class="absolute inset-0 rounded-full bg-[#111827]/60 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer border-2 border-[#0ea5e9]">
                            <svg class="w-6 h-6 text-[#0ea5e9]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                    </div>
                    <div>
                        <p class="font-bold text-[#0ea5e9] text-lg">{{ $profile?->display_label ?? $user->name }}</p>
                        <p class="text-sm font-medium text-[#0284c7]">{{ $user->email }}</p>
                        <p class="text-xs text-[#0284c7]/70 mt-1 font-semibold">Member since {{ $user->created_at->format('M Y') }}</p>
                    </div>
                </div>

                {{-- Avatar Upload Form --}}
                <div class="rounded-xl border border-[#374151]/60 bg-[#1f2937]/40 backdrop-blur-md shadow-xl p-5 space-y-4">
                    <h4 class="font-bold text-[#0284c7] text-sm">Update Avatar</h4>

                    <form method="POST" action="{{ route('profile.avatar.update') }}" enctype="multipart/form-data"
                          x-data="{ uploading: false }" @submit="uploading = true">
                        @csrf
                        @method('POST')

                        {{-- Avatar Preview --}}
                        <div x-show="avatarPreview" class="mb-3">
                            <img :src="avatarPreview" alt="Preview" class="w-20 h-20 rounded-full object-cover mx-auto border-2 border-[#0ea5e9] shadow-[0_0_15px_rgba(14,165,233,0.3)]">
                        </div>

                        <div class="space-y-4">
                            <label class="block">
                                <div class="flex items-center justify-center w-full h-24 border-2 border-dashed border-[#374151]/80 bg-[#111827]/40 rounded-xl cursor-pointer hover:border-[#0ea5e9] hover:bg-[#0ea5e9]/5 transition-colors group">
                                    <div class="text-center">
                                        <svg class="w-6 h-6 text-[#0284c7] group-hover:text-[#0ea5e9] mx-auto mb-1 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                                        </svg>
                                        <p class="text-xs font-semibold text-[#0284c7] group-hover:text-[#0ea5e9]">JPEG, PNG or WebP — max 2MB</p>
                                    </div>
                                </div>
                                <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="sr-only"
                                    @change="
                                        const file = $event.target.files[0];
                                        if (file) {
                                            const reader = new FileReader();
                                            reader.onload = e => avatarPreview = e.target.result;
                                            reader.readAsDataURL(file);
                                        }
                                    "
                                >
                            </label>

                            @error('avatar')
                                <p class="text-xs text-red-400 font-semibold flex items-center"><svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>{{ $message }}</p>
                            @enderror

                            <button type="submit" :disabled="uploading" class="w-full relative group overflow-hidden rounded-xl bg-[#0ea5e9] hover:bg-[#0284c7] transition-colors duration-300 disabled:opacity-60 disabled:cursor-not-allowed">
                                <div class="relative flex items-center justify-center py-2.5 px-4 text-sm font-semibold text-white shadow-[0_0_15px_rgba(14,165,233,0.3)] group-hover:shadow-[0_0_20px_rgba(14,165,233,0.5)] transition-all">
                                    <span x-show="!uploading">Upload Avatar</span>
                                    <span x-show="uploading" class="flex items-center">
                                        <svg class="w-4 h-4 mr-2 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                        Uploading...
                                    </span>
                                </div>
                            </button>
                        </div>
                    </form>

                    {{-- Remove Avatar --}}
                    @if($profile?->avatar_path)
                    <form method="POST" action="{{ route('profile.avatar.remove') }}" onsubmit="return confirm('Remove your avatar and reset to default?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full text-xs font-bold text-red-400 hover:text-red-300 hover:underline transition-colors mt-2">
                            Remove Avatar
                        </button>
                    </form>
                    @endif
                </div>
            </div>

            {{-- Profile Form Column --}}
            <div class="lg:col-span-2">
                <div class="rounded-xl border border-[#374151]/60 bg-[#1f2937]/40 backdrop-blur-md shadow-xl overflow-hidden relative">
                    <div class="absolute top-0 left-0 w-full h-1 bg-[#0ea5e9]"></div>

                    <div class="border-b border-[#374151]/60 px-6 py-4 bg-[#111827]/20">
                        <h3 class="font-bold text-[#0284c7] text-lg">Personal Information</h3>
                    </div>

                    <div class="p-6">
                        <form method="POST" action="{{ route('profile.update') }}" class="space-y-6">
                            @csrf
                            @method('PUT')

                            {{-- Full Name (read-only) --}}
                            <div>
                                <label class="block text-sm font-bold text-[#0284c7] mb-1.5">Full Name</label>
                                <input type="text" value="{{ $user->name }}" disabled
                                    class="w-full bg-[#111827]/70 border border-[#374151]/60 rounded-xl py-3 px-4 text-white/70 focus:outline-none cursor-not-allowed transition-all duration-200">
                                <p class="text-xs text-[#0284c7]/80 mt-1.5 font-medium">Full name is set during registration and cannot be changed here.</p>
                            </div>

                            {{-- Email (read-only) --}}
                            <div>
                                <label class="block text-sm font-bold text-[#0284c7] mb-1.5">Email Address</label>
                                <div class="relative">
                                    <input type="email" value="{{ $user->email }}" disabled
                                        class="w-full bg-[#111827]/70 border border-[#374151]/60 rounded-xl py-3 pl-4 pr-24 text-white/70 focus:outline-none cursor-not-allowed transition-all duration-200">

                                    @if($user->hasVerifiedEmail())
                                        <span class="absolute right-3 top-1/2 -translate-y-1/2 bg-[#10b981]/10 text-[#10b981] border border-[#10b981]/20 px-2.5 py-1 rounded-md text-xs font-bold shadow-[0_0_10px_rgba(16,185,129,0.2)]">Verified</span>
                                    @else
                                        <span class="absolute right-3 top-1/2 -translate-y-1/2 bg-amber-500/10 text-amber-500 border border-amber-500/20 px-2.5 py-1 rounded-md text-xs font-bold">Unverified</span>
                                    @endif
                                </div>
                            </div>

                            <div class="h-px w-full bg-[#374151]/60 my-6"></div>

                            {{-- Display Name --}}
                            <div>
                                <label for="display_name" class="block text-sm font-bold text-[#0284c7] mb-1.5">Display Name</label>
                                <input type="text" id="display_name" name="display_name" value="{{ old('display_name', $profile?->display_name) }}" maxlength="100" placeholder="How should we display your name?"
                                    class="w-full bg-[#111827] border border-[#374151]/60 rounded-xl py-3 px-4 text-white placeholder-[#0284c7]/50 focus:ring-2 focus:ring-[#0ea5e9]/50 focus:border-[#0ea5e9] transition-all duration-200 @error('display_name') border-red-500 @enderror">
                                @error('display_name') <p class="text-xs text-red-400 font-semibold mt-1">{{ $message }}</p> @enderror
                            </div>

                            {{-- Phone --}}
                            <div>
                                <label for="phone" class="block text-sm font-bold text-[#0284c7] mb-1.5">Phone Number</label>
                                <input type="tel" id="phone" name="phone" value="{{ old('phone', $profile?->phone) }}" maxlength="30" placeholder="+1 234 567 8900"
                                    class="w-full bg-[#111827] border border-[#374151]/60 rounded-xl py-3 px-4 text-white placeholder-[#0284c7]/50 focus:ring-2 focus:ring-[#0ea5e9]/50 focus:border-[#0ea5e9] transition-all duration-200 @error('phone') border-red-500 @enderror">
                                <p class="text-xs text-[#0284c7]/80 mt-1.5 font-medium">Required for SMS notifications. Include country code.</p>
                                @error('phone') <p class="text-xs text-red-400 font-semibold mt-1">{{ $message }}</p> @enderror
                            </div>

                            {{-- Country + Timezone --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <div>
                                    <label for="country" class="block text-sm font-bold text-[#0284c7] mb-1.5">Country</label>
                                    <select id="country" name="country"
                                        class="w-full bg-[#111827] border border-[#374151]/60 rounded-xl py-3 px-4 text-white focus:ring-2 focus:ring-[#0ea5e9]/50 focus:border-[#0ea5e9] transition-all duration-200 @error('country') border-red-500 @enderror">
                                        <option value="" class="text-gray-500">Select country...</option>
                                        @foreach($countryOptions as $value => $label)
                                            <option value="{{ $value }}" {{ old('country', $profile?->country) === $value ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('country') <p class="text-xs text-red-400 font-semibold mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label for="timezone" class="block text-sm font-bold text-[#0284c7] mb-1.5">Timezone <span class="text-[#0ea5e9]">*</span></label>
                                    <select id="timezone" name="timezone"
                                        class="w-full bg-[#111827] border border-[#374151]/60 rounded-xl py-3 px-4 text-white focus:ring-2 focus:ring-[#0ea5e9]/50 focus:border-[#0ea5e9] transition-all duration-200 @error('timezone') border-red-500 @enderror">
                                        @foreach($timezoneOptions as $value => $label)
                                            <option value="{{ $value }}" {{ old('timezone', $profile?->timezone ?? 'UTC') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <p class="text-xs text-[#0284c7]/80 mt-1.5 font-medium">Used for all date/time display and trade scheduling.</p>
                                    @error('timezone') <p class="text-xs text-red-400 font-semibold mt-1">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            {{-- Bio --}}
                            <div>
                                <label for="bio" class="block text-sm font-bold text-[#0284c7] mb-1.5 flex justify-between">
                                    <span>Bio</span>
                                    <span class="text-[#0284c7]/70 font-semibold text-xs"><span x-text="charCount"></span>/500</span>
                                </label>
                                <textarea id="bio" name="bio" rows="3" maxlength="500" placeholder="A brief note about your trading style or goals..." @input="charCount = $event.target.value.length"
                                    class="w-full bg-[#111827] border border-[#374151]/60 rounded-xl py-3 px-4 text-white placeholder-[#0284c7]/50 focus:ring-2 focus:ring-[#0ea5e9]/50 focus:border-[#0ea5e9] transition-all duration-200 resize-none @error('bio') border-red-500 @enderror"
                                >{{ old('bio', $profile?->bio) }}</textarea>
                                @error('bio') <p class="text-xs text-red-400 font-semibold mt-1">{{ $message }}</p> @enderror
                            </div>

                            {{-- Submit --}}
                            <div class="flex justify-end pt-2 border-t border-[#374151]/60">
                                <button type="submit" class="relative group overflow-hidden rounded-xl bg-[#0ea5e9] hover:bg-[#0284c7] transition-colors duration-300">
                                    <div class="relative flex items-center justify-center py-3 px-6 text-sm font-semibold text-white shadow-[0_0_15px_rgba(14,165,233,0.3)] group-hover:shadow-[0_0_20px_rgba(14,165,233,0.5)] transition-all">
                                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        Save Profile
                                    </div>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ================================================================
         TAB: SECURITY
         ================================================================ --}}
    <div x-show="activeTab === 'security'" x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" style="display: none;">

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">

            {{-- Change Password Card --}}
            <div class="rounded-xl border border-[#374151]/60 bg-[#1f2937]/40 backdrop-blur-md shadow-xl overflow-hidden relative">
                <div class="absolute top-0 left-0 w-full h-1 bg-red-500"></div>

                <div class="border-b border-[#374151]/60 px-6 py-4 bg-[#111827]/20">
                    <h3 class="font-bold text-red-400 text-lg">Change Password</h3>
                </div>

                <div class="p-6">
                    <form method="POST" action="{{ route('profile.password.update') }}" class="space-y-6"
                          x-data="{ showCurrent: false, showNew: false, showConfirm: false }">
                        @csrf
                        @method('PUT')

                        {{-- Current Password --}}
                        <div>
                            <label for="current_password" class="block text-sm font-bold text-[#0284c7] mb-1.5">Current Password</label>
                            <div class="relative">
                                <input :type="showCurrent ? 'text' : 'password'" id="current_password" name="current_password" autocomplete="current-password" placeholder="Enter your current password"
                                    class="w-full bg-[#111827] border border-[#374151]/60 rounded-xl py-3 pl-4 pr-12 text-white placeholder-[#0284c7]/50 focus:ring-2 focus:ring-[#0ea5e9]/50 focus:border-[#0ea5e9] transition-all duration-200 @error('current_password') border-red-500 @enderror">
                                <button type="button" @click="showCurrent = !showCurrent" class="absolute right-3 top-1/2 -translate-y-1/2 text-[#0284c7] hover:text-[#0ea5e9] transition-colors">
                                    <svg x-show="!showCurrent" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <svg x-show="showCurrent" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                                </button>
                            </div>
                            @error('current_password') <p class="text-xs text-red-400 font-semibold mt-1">{{ $message }}</p> @enderror
                        </div>

                        {{-- New Password --}}
                        <div>
                            <label for="password" class="block text-sm font-bold text-[#0284c7] mb-1.5">New Password</label>
                            <div class="relative">
                                <input :type="showNew ? 'text' : 'password'" id="password" name="password" autocomplete="new-password" placeholder="Minimum 8 characters"
                                    class="w-full bg-[#111827] border border-[#374151]/60 rounded-xl py-3 pl-4 pr-12 text-white placeholder-[#0284c7]/50 focus:ring-2 focus:ring-[#0ea5e9]/50 focus:border-[#0ea5e9] transition-all duration-200 @error('password') border-red-500 @enderror">
                                <button type="button" @click="showNew = !showNew" class="absolute right-3 top-1/2 -translate-y-1/2 text-[#0284c7] hover:text-[#0ea5e9] transition-colors">
                                    <svg x-show="!showNew" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <svg x-show="showNew" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                                </button>
                            </div>
                            <p class="text-xs text-[#0284c7]/80 mt-1.5 font-medium">Must be at least 8 characters with uppercase, lowercase, and numbers.</p>
                            @error('password') <p class="text-xs text-red-400 font-semibold mt-1">{{ $message }}</p> @enderror
                        </div>

                        {{-- Confirm Password --}}
                        <div>
                            <label for="password_confirmation" class="block text-sm font-bold text-[#0284c7] mb-1.5">Confirm New Password</label>
                            <div class="relative">
                                <input :type="showConfirm ? 'text' : 'password'" id="password_confirmation" name="password_confirmation" autocomplete="new-password" placeholder="Repeat your new password"
                                    class="w-full bg-[#111827] border border-[#374151]/60 rounded-xl py-3 pl-4 pr-12 text-white placeholder-[#0284c7]/50 focus:ring-2 focus:ring-[#0ea5e9]/50 focus:border-[#0ea5e9] transition-all duration-200">
                                <button type="button" @click="showConfirm = !showConfirm" class="absolute right-3 top-1/2 -translate-y-1/2 text-[#0284c7] hover:text-[#0ea5e9] transition-colors">
                                    <svg x-show="!showConfirm" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <svg x-show="showConfirm" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                                </button>
                            </div>
                        </div>

                        <div class="flex justify-end pt-2 border-t border-[#374151]/60">
                            {{-- Destructive Action Premium Button --}}
                            <button type="submit" class="relative group overflow-hidden rounded-xl bg-red-500 hover:bg-red-600 transition-colors duration-300">
                                <div class="relative flex items-center justify-center py-3 px-6 text-sm font-semibold text-white shadow-[0_0_15px_rgba(239,68,68,0.3)] group-hover:shadow-[0_0_20px_rgba(239,68,68,0.5)] transition-all">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                    Change Password
                                </div>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Account Info Card --}}
            <div class="rounded-xl border border-[#374151]/60 bg-[#1f2937]/40 backdrop-blur-md shadow-xl overflow-hidden relative">
                <div class="absolute top-0 left-0 w-full h-1 bg-[#0ea5e9]"></div>

                <div class="border-b border-[#374151]/60 px-6 py-4 bg-[#111827]/20">
                    <h3 class="font-bold text-[#0284c7] text-lg">Account Information</h3>
                </div>

                <div class="p-6 space-y-3">
                    <div class="flex items-center justify-between py-3 border-b border-[#374151]/60">
                        <span class="text-sm font-bold text-[#0284c7]">Account ID</span>
                        <span class="text-sm font-mono font-bold text-[#0ea5e9]">#{{ str_pad((string)$user->id, 6, '0', STR_PAD_LEFT) }}</span>
                    </div>
                    <div class="flex items-center justify-between py-3 border-b border-[#374151]/60">
                        <span class="text-sm font-bold text-[#0284c7]">Email Status</span>
                        @if($user->hasVerifiedEmail())
                            <span class="bg-[#10b981]/10 text-[#10b981] border border-[#10b981]/20 px-2.5 py-1 rounded-md text-xs font-bold shadow-[0_0_10px_rgba(16,185,129,0.2)]">Verified</span>
                        @else
                            <span class="bg-amber-500/10 text-amber-500 border border-amber-500/20 px-2.5 py-1 rounded-md text-xs font-bold">Not Verified</span>
                        @endif
                    </div>
                    <div class="flex items-center justify-between py-3 border-b border-[#374151]/60">
                        <span class="text-sm font-bold text-[#0284c7]">Member Since</span>
                        <span class="text-sm font-bold text-white">{{ $user->created_at->format('d M Y') }}</span>
                    </div>
                    <div class="flex items-center justify-between py-3">
                        <span class="text-sm font-bold text-[#0284c7]">Last Updated</span>
                        <span class="text-sm font-bold text-white">{{ $user->updated_at->diffForHumans() }}</span>
                    </div>
                </div>
            </div>

        </div>
    </div>

</div>
@endsection
