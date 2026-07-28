@extends('layouts.guest')
@section('page-title', 'Create New Password')

@section('content')
<!-- Premium card with glassmorphism backdrop blur -->
<div class="bg-[#1f2937]/40 backdrop-blur-md border border-[#374151]/60 rounded-2xl shadow-2xl p-8 relative overflow-hidden">

    <!-- Subtle top glow effect using EXACT Primary #0ea5e9 -->
    <div class="absolute top-0 left-0 w-full h-1 bg-[#0ea5e9]"></div>

    <div class="mb-8 text-center">
        <!-- Header uses White for strong contrast -->
        <h2 class="text-2xl font-bold text-white tracking-tight">Create New Password</h2>
        <!-- Subtitle uses Slate-400 -->
        <p class="text-sm text-slate-400 mt-2 font-medium">Enter your new password to regain access</p>
    </div>

    <form action="{{ route('password.store') }}" method="POST" class="space-y-5">
        @csrf
        <!-- Hidden token field -->
        <input type="hidden" name="token" value="{{ $token }}">

        <!-- Email Field (Readonly) -->
        <div>
            <!-- Label uses Slate-300 -->
            <label class="block text-sm font-semibold text-slate-300 mb-1.5">Email Address</label>
            <div class="relative">
                <!-- Icon uses Slate-400 -->
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"/></svg>
                </div>
                <!-- Input focus rings use primary #0ea5e9, placeholders use slate-500, text uses slate-400 to indicate readonly -->
                <input type="email" name="email" value="{{ $email ?? old('email') }}" readonly
                    class="w-full bg-[#111827]/70 border border-[#374151]/60 rounded-xl py-3 pl-10 pr-4 text-slate-400 placeholder-slate-500 focus:ring-2 focus:ring-[#0ea5e9]/50 focus:border-[#0ea5e9] transition-all duration-200 cursor-not-allowed"
                    placeholder="trader@example.com" required>
            </div>
        </div>

        <!-- New Password Field -->
        <div>
            <!-- Label uses Slate-300 -->
            <label class="block text-sm font-semibold text-slate-300 mb-1.5">New Password</label>
            <div class="relative">
                <!-- Icon uses Slate-400 -->
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                </div>
                <input type="password" name="password"
                    class="w-full bg-[#111827] border border-[#374151]/60 rounded-xl py-3 pl-10 pr-4 text-white placeholder-slate-500 focus:ring-2 focus:ring-[#0ea5e9]/50 focus:border-[#0ea5e9] transition-all duration-200"
                    placeholder="••••••••" required autofocus>
            </div>
        </div>

        <!-- Confirm New Password Field -->
        <div>
            <!-- Label uses Slate-300 -->
            <label class="block text-sm font-semibold text-slate-300 mb-1.5">Confirm New Password</label>
            <div class="relative">
                <!-- Icon uses Slate-400 -->
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </div>
                <input type="password" name="password_confirmation"
                    class="w-full bg-[#111827] border border-[#374151]/60 rounded-xl py-3 pl-10 pr-4 text-white placeholder-slate-500 focus:ring-2 focus:ring-[#0ea5e9]/50 focus:border-[#0ea5e9] transition-all duration-200"
                    placeholder="••••••••" required>
            </div>
        </div>

        <!-- Error Handling -->
        @if ($errors->any())
            <div class="bg-red-500/10 border border-red-500/20 text-red-400 text-sm p-3 rounded-lg flex items-start mt-4">
                <svg class="w-5 h-5 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <!-- Solid #0ea5e9 Button (Hover is your Dark Accent #0284c7) -->
        <button type="submit" class="w-full relative group overflow-hidden rounded-xl bg-[#0ea5e9] hover:bg-[#0284c7] transition-colors duration-300 mt-4">
            <div class="relative flex items-center justify-center py-3.5 px-4 font-semibold text-white shadow-[0_0_20px_rgba(14,165,233,0.3)] group-hover:shadow-[0_0_25px_rgba(14,165,233,0.5)] transition-all">
                Reset Password
                <svg class="w-4 h-4 ml-2 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            </div>
        </button>
    </form>
</div>
@endsection
