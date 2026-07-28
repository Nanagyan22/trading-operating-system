@extends('layouts.guest')
@section('page-title', 'Sign In')

@section('content')
<!-- Trading-style premium card with glassmorphism backdrop blur -->
<div class="bg-[#1f2937]/40 backdrop-blur-md border border-[#374151]/60 rounded-2xl shadow-2xl p-8 relative overflow-hidden">

    <!-- Subtle top glow effect using EXACT Primary #0ea5e9 -->
    <div class="absolute top-0 left-0 w-full h-1 bg-[#0ea5e9]"></div>

    <div class="mb-8 text-center">
        <!-- Header uses White for strong contrast -->
        <h2 class="text-2xl font-bold text-white tracking-tight">Welcome Back</h2>
        <!-- Subtitle uses Slate-400 -->
        <p class="text-sm text-slate-400 mt-2 font-medium">Sign in to access your trading dashboard</p>
    </div>

    <form action="{{ route('login') }}" method="POST" class="space-y-6">
        @csrf

        <!-- Email Field -->
        <div>
            <!-- Label uses Slate-300 -->
            <label class="block text-sm font-semibold text-slate-300 mb-1.5">Email Address</label>
            <div class="relative">
                <!-- Icon uses Slate-400 -->
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"/></svg>
                </div>
                <!-- Input focus rings use primary #0ea5e9, placeholders use slate-500 -->
                <input type="email" name="email" value="{{ old('email') }}"
                    class="w-full bg-[#111827] border border-[#374151]/60 rounded-xl py-3 pl-10 pr-4 text-white placeholder-slate-500 focus:ring-2 focus:ring-[#0ea5e9]/50 focus:border-[#0ea5e9] transition-all duration-200"
                    placeholder="trader@example.com" required autofocus>
            </div>
        </div>

        <!-- Password Field with Alpine.js -->
        <div x-data="passwordAnalyzer()">
            <div class="flex items-center justify-between mb-1.5">
                <!-- Label uses Slate-300 -->
                <label class="block text-sm font-semibold text-slate-300">Password</label>
                <!-- Primary #0ea5e9 for the link -->
                <a href="{{ route('password.request') }}" class="text-xs font-semibold text-[#0ea5e9] hover:text-[#0284c7] transition-colors">Forgot password?</a>
            </div>

            <div class="relative">
                <!-- Icon uses Slate-400 -->
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                </div>

                <!-- Input placeholder uses Slate-500 -->
                <input :type="show ? 'text' : 'password'" name="password" x-model="password" @focus="focused = true" @keyup.window="checkCapsLock($event)"
                    class="w-full bg-[#111827] border border-[#374151]/60 rounded-xl py-3 pl-10 pr-12 text-white placeholder-slate-500 focus:ring-2 focus:ring-[#0ea5e9]/50 focus:border-[#0ea5e9] transition-all duration-200"
                    placeholder="••••••••" required>

                <!-- Eye Icon Toggle uses Slate-400 by default -->
                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-[#0ea5e9] transition-colors">
                    <svg x-show="!show" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <svg x-show="show" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.05 0 01-4.132 5.411m0 0L21 21"/></svg>
                </button>
            </div>

            <!-- Caps Lock Warning -->
            <div x-show="capsLock" x-collapse>
                <p class="text-xs text-amber-400 mt-2 flex items-center font-semibold">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    Caps Lock is ON
                </p>
            </div>

            <!-- Interactive Password Strength & Requirements -->
            <div x-show="focused || password.length > 0" x-collapse class="mt-4 bg-[#111827]/50 rounded-xl p-4 border border-[#374151]/60">
                <div class="h-1.5 w-full bg-[#1f2937] rounded-full overflow-hidden mb-3">
                    <div class="h-full transition-all duration-300 rounded-full"
                         :class="{
                            'w-0': score === 0,
                            'w-1/4 bg-red-500': score === 1,
                            'w-2/4 bg-amber-500': score === 2,
                            'w-3/4 bg-[#0ea5e9]': score === 3,
                            'w-full bg-[#10b981] shadow-[0_0_10px_rgba(16,185,129,0.5)]': score === 4
                         }">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 text-xs">
                    <!-- Default text uses Slate-400, successful checks use Profit Green #10b981 -->
                    <div class="flex items-center space-x-1.5 font-medium" :class="hasLength ? 'text-[#10b981]' : 'text-slate-400'">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" x-show="hasLength"/><circle cx="12" cy="12" r="9" stroke-width="2" x-show="!hasLength" opacity="0.5"/></svg>
                        <span>8+ Characters</span>
                    </div>
                    <div class="flex items-center space-x-1.5 font-medium" :class="hasUpper ? 'text-[#10b981]' : 'text-slate-400'">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" x-show="hasUpper"/><circle cx="12" cy="12" r="9" stroke-width="2" x-show="!hasUpper" opacity="0.5"/></svg>
                        <span>Uppercase Letter</span>
                    </div>
                    <div class="flex items-center space-x-1.5 font-medium" :class="hasNumber ? 'text-[#10b981]' : 'text-slate-400'">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" x-show="hasNumber"/><circle cx="12" cy="12" r="9" stroke-width="2" x-show="!hasNumber" opacity="0.5"/></svg>
                        <span>One Number</span>
                    </div>
                    <div class="flex items-center space-x-1.5 font-medium" :class="hasSpecial ? 'text-[#10b981]' : 'text-slate-400'">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" x-show="hasSpecial"/><circle cx="12" cy="12" r="9" stroke-width="2" x-show="!hasSpecial" opacity="0.5"/></svg>
                        <span>Special Symbol</span>
                    </div>
                </div>
            </div>
        </div>

        @if ($errors->any())
            <div class="bg-red-500/10 border border-red-500/20 text-red-400 text-sm p-3 rounded-lg flex items-start">
                <svg class="w-5 h-5 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <!-- Solid #0ea5e9 Button (Hover is your Dark Accent #0284c7) -->
        <button type="submit" class="w-full relative group overflow-hidden rounded-xl bg-[#0ea5e9] hover:bg-[#0284c7] transition-colors duration-300">
            <div class="relative flex items-center justify-center py-3.5 px-4 font-semibold text-white shadow-[0_0_20px_rgba(14,165,233,0.3)] group-hover:shadow-[0_0_25px_rgba(14,165,233,0.5)] transition-all">
                Access Dashboard
                <svg class="w-4 h-4 ml-2 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </div>
        </button>
    </form>

    <!-- Bottom text uses Slate-400, leaving link in Primary Blue -->
    <p class="mt-8 text-center text-sm text-slate-400 font-medium border-t border-[#374151]/60 pt-6">
        Don't have a trading account?
        <a href="{{ route('register') }}" class="font-bold text-[#0ea5e9] hover:text-[#0284c7] hover:underline transition-colors">Register here</a>
    </p>
</div>

<!-- Alpine Logic for Password Analyzer -->
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('passwordAnalyzer', () => ({
            show: false,
            focused: false,
            password: '',
            capsLock: false,

            get hasLength() { return this.password.length >= 8; },
            get hasUpper() { return /[A-Z]/.test(this.password); },
            get hasNumber() { return /[0-9]/.test(this.password); },
            get hasSpecial() { return /[^A-Za-z0-9]/.test(this.password); },

            get score() {
                let s = 0;
                if(this.hasLength) s++;
                if(this.hasUpper) s++;
                if(this.hasNumber) s++;
                if(this.hasSpecial) s++;
                return s;
            },

            checkCapsLock(e) {
                if (e.getModifierState) {
                    this.capsLock = e.getModifierState('CapsLock');
                }
            }
        }))
    })
</script>
@endsection
