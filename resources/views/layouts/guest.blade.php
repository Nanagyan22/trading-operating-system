<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('page-title') — {{ config('app.name') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#111827] text-gray-100 antialiased font-sans min-h-screen flex flex-col items-center justify-center p-4 selection:bg-[#0ea5e9] selection:text-white">

    <!-- Premium Branding / Logo -->
    <div class="mb-8 flex flex-col items-center text-center">
        <!-- Strictly #0ea5e9 for the logo block -->
        <div class="w-14 h-14 rounded-2xl bg-[#0ea5e9] flex items-center justify-center shadow-lg shadow-[#0ea5e9]/40 mb-4">
            <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
            </svg>
        </div>
        <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white drop-shadow-md">
            {{ config('app.name') }}
        </h1>
        <p class="text-sm text-[#0ea5e9] font-medium mt-2 tracking-wide uppercase">Professional Automated Trading</p>
    </div>

    <!-- Inject the Form Here -->
    <div class="w-full max-w-md">
        @yield('content')
    </div>

    <!-- Footer -->
    <p class="mt-10 text-xs text-gray-500 font-medium tracking-wide">
        &copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
    </p>

</body>
</html>
