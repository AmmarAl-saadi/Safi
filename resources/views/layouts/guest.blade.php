<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ app()->getLocale() === 'ar' ? 'صافي | تسجيل الدخول' : 'Safi | Log In' }}</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/img/favicon.png?v=3.0">
    <link rel="shortcut icon" href="/favicon.ico?v=3.0">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#fffef9] font-sans antialiased text-slate-800">
    <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 px-4">
        <!-- Lang switcher -->
        <div class="mb-4 flex items-center bg-white rounded-xl p-1 border border-slate-200 text-xs font-semibold shadow-sm">
            <a href="{{ route('locale.switch', 'ar') }}" class="px-3 py-1 rounded-lg transition {{ app()->getLocale() === 'ar' ? 'bg-[#0b5497] text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                عربي
            </a>
            <a href="{{ route('locale.switch', 'en') }}" class="px-3 py-1 rounded-lg transition {{ app()->getLocale() === 'en' ? 'bg-[#0b5497] text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                English
            </a>
        </div>

        <div class="text-center mb-6">
            <h1 class="text-3xl font-black text-[#0b5497] tracking-tight">
                {{ app()->getLocale() === 'ar' ? 'صافي' : 'Safi' }}
            </h1>
            <p class="mt-1 text-xs text-slate-500 font-semibold">
                {{ __('safi.tagline') }}
            </p>
        </div>

        <div class="w-full sm:max-w-md px-8 py-8 bg-white shadow-xl border border-slate-200 rounded-2xl">
            {{ $slot }}
        </div>
    </div>
</body>
</html>
