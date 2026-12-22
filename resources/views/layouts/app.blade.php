<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ app()->getLocale() === 'ar' ? 'صافي | ' . ($header ?? __('safi.dashboard')) : 'Safi | ' . ($header ?? __('safi.dashboard')) }}</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/img/favicon.png?v=3.0">
    <link rel="shortcut icon" href="/favicon.ico?v=3.0">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- FaceAttend Core CSS and Tailwind -->
    <link rel="stylesheet" href="/css/faceattend.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- html-to-image and jsPDF for 100% Native Arabic Font Rendering in PDFs -->
    <script src="/js/html-to-image.min.js"></script>
    <script src="/js/jspdf.umd.min.js"></script>
    <script src="/js/html2pdf.bundle.min.js"></script>
</head>
<body class="bg-[#FEFCEF] font-sans antialiased text-slate-800" x-data="{ mobileOpen: false }">
    <div class="h-screen flex flex-col md:flex-row overflow-hidden">
        <!-- Backdrop for mobile drawer -->
        <div x-show="mobileOpen" 
             x-transition:enter="transition-opacity ease-linear duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-linear duration-300"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="mobileOpen = false"
             class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-40 md:hidden" 
             style="display: none;"></div>

        <!-- Exact FaceAttend Ocean Blue Sidebar (Desktop Fixed & Mobile Drawer) -->
        <aside class="fixed inset-y-0 start-0 z-50 w-72 bg-[#66001F] text-white flex flex-col shadow-2xl transition-transform duration-300 ease-in-out md:static md:translate-x-0 md:w-64 md:h-full md:z-20 md:flex-shrink-0 no-print border-e border-white/10"
               :class="mobileOpen ? 'translate-x-0' : '-translate-x-full rtl:translate-x-full md:translate-x-0 rtl:md:translate-x-0'">
            <!-- Sidebar Brand Header -->
            <div class="h-20 px-5 py-4 flex items-center justify-between border-b border-white/15 bg-[#66001F] flex-shrink-0">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2">
                    <div class="flex-1 min-w-0">
                        <div class="text-xl font-black tracking-tight text-white leading-tight">
                            {{ app()->getLocale() === 'ar' ? 'صافي' : 'Safi' }}
                        </div>
                        <div class="text-[11px] text-ocean-100/80 font-medium truncate">
                            {{ app()->getLocale() === 'ar' ? 'نظام تتبع الأرباح والمخزون' : 'Profit & Inventory System' }}
                        </div>
                    </div>
                </a>
                <button type="button" @click="mobileOpen = false" class="md:hidden text-white/80 hover:text-white p-2 rounded-lg hover:bg-white/10">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Nav Links (Scrolls independently) -->
            <div class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition {{ request()->routeIs('dashboard') ? 'bg-white text-[#66001F] shadow-lg shadow-black/10' : 'text-white/90 hover:bg-white/15 hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('dashboard') ? 'text-[#66001F]' : 'text-white/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    <span>{{ __('safi.dashboard') }}</span>
                </a>

                <div class="pt-3 pb-1 px-3 text-[10px] font-extrabold text-ocean-200/70 uppercase tracking-widest">
                    {{ __('safi.purchases') }} & {{ __('safi.sales') }}
                </div>

                <a href="{{ route('purchases.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-bold transition {{ request()->routeIs('purchases.*') ? 'bg-white text-[#66001F] shadow-lg shadow-black/10' : 'text-white/90 hover:bg-white/15 hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('purchases.*') ? 'text-[#66001F]' : 'text-white/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    <span>{{ __('safi.purchases') }}</span>
                </a>

                <a href="{{ route('sales.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-bold transition {{ request()->routeIs('sales.*') ? 'bg-white text-[#66001F] shadow-lg shadow-black/10' : 'text-white/90 hover:bg-white/15 hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('sales.*') ? 'text-[#66001F]' : 'text-white/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ __('safi.sales') }}</span>
                </a>

                <a href="{{ route('parties.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-bold transition {{ request()->routeIs('parties.*') ? 'bg-white text-[#66001F] shadow-lg shadow-black/10' : 'text-white/90 hover:bg-white/15 hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('parties.*') ? 'text-[#66001F]' : 'text-white/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    <span>{{ __('safi.parties') }}</span>
                </a>

                <a href="{{ route('employees.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-bold transition {{ request()->routeIs('employees.*') ? 'bg-white text-[#66001F] shadow-lg shadow-black/10' : 'text-white/90 hover:bg-white/15 hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('employees.*') ? 'text-[#66001F]' : 'text-white/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    <span>{{ app()->getLocale() === 'ar' ? 'الموظفون' : 'Employees' }}</span>
                </a>

                <div class="pt-3 pb-1 px-3 text-[10px] font-extrabold text-ocean-200/70 uppercase tracking-widest">
                    {{ __('safi.treasury') }}
                </div>

                <a href="{{ route('treasury.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-bold transition {{ request()->routeIs('treasury.*') ? 'bg-white text-[#66001F] shadow-lg shadow-black/10' : 'text-white/90 hover:bg-white/15 hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('treasury.*') ? 'text-[#66001F]' : 'text-white/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                    </svg>
                    <span>{{ __('safi.treasury') }}</span>
                </a>

                <div class="pt-3 pb-1 px-3 text-[10px] font-extrabold text-ocean-200/70 uppercase tracking-widest">
                    {{ __('safi.expenses') }} & {{ __('safi.incomes') }}
                </div>

                <a href="{{ route('expenses.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-bold transition {{ request()->routeIs('expenses.*') ? 'bg-white text-[#66001F] shadow-lg shadow-black/10' : 'text-white/90 hover:bg-white/15 hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('expenses.*') ? 'text-[#66001F]' : 'text-white/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2zM10 8.5a.5.5 0 11-1 0 .5.5 0 011 0zm5 5a.5.5 0 11-1 0 .5.5 0 011 0z"/></svg>
                    <span>{{ __('safi.expenses') }}</span>
                </a>

                <a href="{{ route('incomes.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-bold transition {{ request()->routeIs('incomes.*') ? 'bg-white text-[#66001F] shadow-lg shadow-black/10' : 'text-white/90 hover:bg-white/15 hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('incomes.*') ? 'text-[#66001F]' : 'text-white/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7"/></svg>
                    <span>{{ __('safi.incomes') }}</span>
                </a>

                <div class="pt-3 pb-1 px-3 text-[10px] font-extrabold text-ocean-200/70 uppercase tracking-widest">
                    {{ __('safi.reports') }}
                </div>

                <a href="{{ route('reports.daily') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-bold transition {{ request()->routeIs('reports.daily') ? 'bg-white text-[#66001F] shadow-lg shadow-black/10' : 'text-white/90 hover:bg-white/15 hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('reports.daily') ? 'text-[#66001F]' : 'text-white/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>{{ __('safi.reports_daily') }}</span>
                </a>

                <a href="{{ route('reports.monthly') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-bold transition {{ request()->routeIs('reports.monthly') ? 'bg-white text-[#66001F] shadow-lg shadow-black/10' : 'text-white/90 hover:bg-white/15 hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('reports.monthly') ? 'text-[#66001F]' : 'text-white/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <span>{{ __('safi.reports_monthly') }}</span>
                </a>

                <a href="{{ route('reports.yearly') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-bold transition {{ request()->routeIs('reports.yearly') ? 'bg-white text-[#66001F] shadow-lg shadow-black/10' : 'text-white/90 hover:bg-white/15 hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('reports.yearly') ? 'text-[#66001F]' : 'text-white/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/></svg>
                    <span>{{ __('safi.reports_yearly') }}</span>
                </a>

                <div class="pt-3 pb-1 px-3 text-[10px] font-extrabold text-ocean-200/70 uppercase tracking-widest">
                    {{ __('safi.settings') }}
                </div>

                <a href="{{ route('settings.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-bold transition {{ request()->routeIs('settings.*') ? 'bg-white text-[#66001F] shadow-lg shadow-black/10' : 'text-white/90 hover:bg-white/15 hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('settings.*') ? 'text-[#66001F]' : 'text-white/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>{{ __('safi.settings') }}</span>
                </a>

                <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-bold transition {{ request()->routeIs('profile.*') ? 'bg-white text-[#66001F] shadow-lg shadow-black/10' : 'text-white/90 hover:bg-white/15 hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('profile.*') ? 'text-[#66001F]' : 'text-white/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span>{{ __('safi.account_settings') }}</span>
                </a>
            </div>

            <!-- Sidebar Bottom User Box (EXACTLY AS DRAWN: Administrator profile card PINNED at bottom of sidebar) -->
            <div class="sidebar-user flex-shrink-0" style="display:flex;align-items:center;gap:12px;padding:16px 18px;border-top:1px solid rgba(255,255,255,0.14);background:rgba(0,0,0,0.18);margin-top:auto">
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 flex-1 min-w-0 group" title="{{ __('safi.account_settings') }}">
                    <div class="user-avatar" style="width:38px;height:38px;border-radius:50%;background:#ffffff;color:#66001F;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:1rem;flex-shrink:0;box-shadow:0 2px 8px rgba(0,0,0,0.2)">
                        {{ mb_strtoupper(mb_substr(Auth::user()->name ?? 'A', 0, 1)) }}
                    </div>
                    <div class="user-info" style="flex:1;min-width:0">
                        <span class="user-name" style="display:block;font-size:0.88rem;font-weight:800;color:#ffffff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                            {{ Auth::user()->name }}
                        </span>
                        <span class="user-role" style="display:block;font-size:0.72rem;color:rgba(255,255,255,0.72);font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;text-transform:lowercase!important">
                            {{ Auth::user()->email }}
                        </span>
                    </div>
                </a>

                <form method="POST" action="{{ route('logout') }}" style="margin:0;display:flex">
                    @csrf
                    <button type="submit" class="btn-logout" title="{{ __('safi.logout') }}" style="background:rgba(255,255,255,0.12);border:1px solid rgba(255,255,255,0.2);color:#ffffff;cursor:pointer;padding:7px;border-radius:8px;display:flex;align-items:center;justify-content:center;transition:all 0.2s ease" onmouseover="this.style.background='rgba(239,68,68,0.85)';this.style.borderColor='transparent'" onmouseout="this.style.background='rgba(255,255,255,0.12)';this.style.borderColor='rgba(255,255,255,0.2)'">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 h-full overflow-y-auto">
            <!-- Exact FaceAttend Topbar -->
            <header class="h-16 md:h-18 bg-white border-b border-slate-200 px-4 md:px-6 py-3 md:py-4 flex items-center justify-between shadow-sm no-print sticky top-0 z-30">
                <div class="flex items-center gap-3">
                    <!-- Mobile Hamburger Button -->
                    <button type="button" 
                            @click="mobileOpen = true" 
                            class="md:hidden text-slate-700 hover:text-slate-900 p-2 -ms-2 rounded-xl hover:bg-slate-100 transition focus:outline-none focus:ring-2 focus:ring-[#66001F]"
                            aria-label="Open Navigation Menu">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <h1 class="text-base md:text-xl font-black text-slate-900 tracking-tight truncate">
                        {{ $header ?? __('safi.dashboard') }}
                    </h1>
                </div>

                <!-- Right Topbar Controls -->
                <div class="flex items-center gap-2 md:gap-4">
                    <!-- Language switcher -->
                    <div class="flex items-center bg-slate-100 rounded-xl p-1 border border-slate-200 text-xs font-semibold">
                        <a href="{{ route('locale.switch', 'ar') }}" class="px-2.5 md:px-3 py-1 rounded-lg transition {{ app()->getLocale() === 'ar' ? 'bg-[#66001F] text-white shadow-sm font-bold' : 'text-slate-600 hover:text-slate-900' }}">
                            عربي
                        </a>
                        <a href="{{ route('locale.switch', 'en') }}" class="px-2.5 md:px-3 py-1 rounded-lg transition {{ app()->getLocale() === 'en' ? 'bg-[#66001F] text-white shadow-sm font-bold' : 'text-slate-600 hover:text-slate-900' }}">
                            English
                        </a>
                    </div>
                </div>
            </header>

            <!-- Flash alerts -->
            <div class="px-4 md:px-6 pt-4 md:pt-5 no-print">
                @if(session('success'))
                    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-800 text-sm font-semibold flex items-center justify-between shadow-sm">
                        <div class="flex items-center gap-2">
                            <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span>{{ session('success') }}</span>
                        </div>
                    </div>
                @endif

                @if(session('error'))
                    <div class="p-4 rounded-xl bg-rose-50 border border-rose-300 text-rose-800 text-sm font-semibold flex items-center justify-between shadow-sm">
                        <div class="flex items-center gap-2">
                            <svg class="w-5 h-5 text-rose-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>{{ session('error') }}</span>
                        </div>
                    </div>
                @endif

                @if($errors->any())
                    <div class="p-4 rounded-xl bg-rose-50 border border-rose-300 text-rose-800 text-sm font-medium shadow-sm">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <!-- Page Slot -->
            <main class="flex-1 p-4 md:p-6">
                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
