@extends('layouts.guest')
@section('page-title', 'Forgot Password')

@section('content')
<!-- Premium card with glassmorphism backdrop blur -->
<div class="bg-[#1f2937]/40 backdrop-blur-md border border-[#374151]/60 rounded-2xl shadow-2xl p-8 relative overflow-hidden">

    <!-- Subtle top glow effect using EXACT Primary #0ea5e9 -->
    <div class="absolute top-0 left-0 w-full h-1 bg-[#0ea5e9]"></div>

    <div class="mb-8 text-center">
        <!-- Header text uses White for contrast -->
        <h2 class="text-2xl font-bold text-white tracking-tight">Reset Password</h2>
        <!-- Description text uses Slate-400 to prevent eye strain -->
        <p class="text-sm text-slate-400 mt-2 font-medium">Enter your email address and we will send you a password reset link.</p>
    </div>

    <!-- Success Message using Profit Green #10b981 -->
    @if (session('status'))
        <div class="mb-6 text-sm font-medium text-[#10b981] p-3 bg-[#10b981]/10 border border-[#10b981]/20 rounded-lg flex items-start">
            <svg class="w-5 h-5 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <form action="{{ route('password.email') }}" method="POST" class="space-y-6">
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
                <!-- Input focus rings use primary #0ea5e9, typed text is white, placeholder is Slate-500 -->
                <input type="email" name="email" value="{{ old('email') }}"
                    class="w-full bg-[#111827] border border-[#374151]/60 rounded-xl py-3 pl-10 pr-4 text-white placeholder-slate-500 focus:ring-2 focus:ring-[#0ea5e9]/50 focus:border-[#0ea5e9] transition-all duration-200"
                    placeholder="trader@example.com" required autofocus>
            </div>
        </div>

        <!-- Error Message Styling -->
        @if ($errors->any())
            <div class="bg-red-500/10 border border-red-500/20 text-red-400 text-sm p-3 rounded-lg flex items-start">
                <svg class="w-5 h-5 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <!-- Solid #0ea5e9 Button (Hover is your Dark Accent #0284c7) -->
        <button type="submit" class="w-full relative group overflow-hidden rounded-xl bg-[#0ea5e9] hover:bg-[#0284c7] transition-colors duration-300 mt-2">
            <div class="relative flex items-center justify-center py-3.5 px-4 font-semibold text-white shadow-[0_0_20px_rgba(14,165,233,0.3)] group-hover:shadow-[0_0_25px_rgba(14,165,233,0.5)] transition-all">
                Email Reset Link
                <svg class="w-4 h-4 ml-2 group-hover:translate-x-1 group-hover:-translate-y-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
            </div>
        </button>
    </form>

    <!-- Bottom text uses Slate-400, keeping link Primary Blue -->
    <p class="mt-8 text-center text-sm text-slate-400 font-medium border-t border-[#374151]/60 pt-6">
        Remember your password?
        <a href="{{ route('login') }}" class="font-bold text-[#0ea5e9] hover:text-[#0284c7] hover:underline transition-colors">Sign in</a>
    </p>
</div>
@endsection
