{{--
    Avatar Component
    Usage: <x-avatar :user="$user" size="sm|md|lg|xl" />

    Props:
    - user: The User model instance
    - size: sm (32px) | md (40px) | lg (64px) | xl (128px)
--}}

@props([
    'user',
    'size' => 'md',
])

@php
$sizeClasses = match($size) {
    'sm'  => 'w-8 h-8 text-xs',
    'md'  => 'w-10 h-10 text-sm',
    'lg'  => 'w-16 h-16 text-lg',
    'xl'  => 'w-32 h-32 text-3xl',
    default => 'w-10 h-10 text-sm',
};

$profile    = $user->profile;
$avatarUrl  = $profile?->avatar_path
    ? \Storage::disk('public')->url($profile->avatar_path)
    : null;

$initials   = $user->initials;
@endphp

<div {{ $attributes->merge(['class' => "relative flex-shrink-0 {$sizeClasses}"]) }}>
    @if($avatarUrl)
        <img
            src="{{ $avatarUrl }}"
            alt="{{ $user->name }}"
            class="w-full h-full rounded-full object-cover border-2 border-gray-700"
            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
        >
        <div
            class="w-full h-full rounded-full bg-brand-600 items-center justify-center font-semibold text-white border-2 border-gray-700"
            style="display: none;"
        >
            {{ $initials }}
        </div>
    @else
        <div class="w-full h-full rounded-full bg-brand-600 flex items-center justify-center font-semibold text-white border-2 border-gray-700">
            {{ $initials }}
        </div>
    @endif
</div>
