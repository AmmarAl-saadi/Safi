<x-app-layout>
    <x-slot name="header">
        {{ __('safi.settings') }}
    </x-slot>

    <!-- Top Appliance Header Card -->
    <div class="mb-6 p-6 rounded-2xl bg-gradient-to-r from-ocean-50 via-white to-white border-2 border-ocean shadow-sm">
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-ocean text-white flex items-center justify-center shadow-md">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-xl font-black text-slate-900">{{ __('safi.settings') }}</h2>
                    <p class="text-xs text-slate-500 font-medium">{{ __('safi.tagline') }}</p>
                </div>
            </div>

            <span class="text-xs font-extrabold text-[#66001F] ">
                Safi Financial Appliance
            </span>
        </div>
    </div>

    <!-- Settings Form & Network Access -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Configuration Form -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
            <h3 class="text-base font-bold text-slate-900 mb-4 pb-3 border-b border-slate-100 flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-ocean"></span>
                {{ app()->getLocale() === 'ar' ? 'معلمات النظام والعملة' : 'System & Currency Parameters' }}
            </h3>

            <form method="POST" action="{{ route('settings.update') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                        {{ app()->getLocale() === 'ar' ? 'اسم المنصة / التطبيق' : 'Application Name' }}
                    </label>
                    <input type="text" name="app_name" value="{{ old('app_name', session('settings_app_name', config('app.name', 'Safi'))) }}" required class="w-full text-sm rounded-xl border-slate-300 focus:border-ocean focus:ring-ocean shadow-sm" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                            {{ app()->getLocale() === 'ar' ? 'العملة الافتراضية' : 'Default Currency' }}
                        </label>
                        <select name="currency" class="w-full text-sm rounded-xl border-slate-300 focus:border-ocean focus:ring-ocean shadow-sm">
                            <option value="JOD" {{ old('currency', session('settings_currency', config('app.currency', 'JOD'))) === 'JOD' ? 'selected' : '' }}>دينار أردني (JOD)</option>
                            <option value="USD" {{ old('currency', session('settings_currency')) === 'USD' ? 'selected' : '' }}>US Dollar (USD)</option>
                            <option value="SAR" {{ old('currency', session('settings_currency')) === 'SAR' ? 'selected' : '' }}>ريال سعودي (SAR)</option>
                            <option value="AED" {{ old('currency', session('settings_currency')) === 'AED' ? 'selected' : '' }}>درهم إماراتي (AED)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                            {{ app()->getLocale() === 'ar' ? 'عدد الخانات العشرية (الفلس)' : 'Decimal Precision' }}
                        </label>
                        <input type="number" min="0" max="4" name="currency_decimals" value="{{ old('currency_decimals', session('settings_currency_decimals', config('app.currency_decimals', 3))) }}" required class="w-full text-sm rounded-xl border-slate-300 focus:border-ocean focus:ring-ocean shadow-sm " />
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                        {{ app()->getLocale() === 'ar' ? 'المنطقة الزمنية' : 'Timezone' }}
                    </label>
                    <input type="text" name="timezone" value="{{ old('timezone', session('settings_timezone', config('app.timezone', 'Asia/Amman'))) }}" required class="w-full text-sm rounded-xl border-slate-300 focus:border-ocean focus:ring-ocean shadow-sm " />
                </div>

                <div class="pt-4 flex items-center justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-ocean hover:bg-ocean-700 text-xs font-bold text-white shadow-md transition">
                        {{ __('safi.save') }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Connection and Environment Box (Inspired by FaceAttend) -->
        <div class="space-y-4">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                <h4 class="text-xs font-bold uppercase text-slate-500 tracking-wider mb-3">
                    {{ app()->getLocale() === 'ar' ? 'معلومات الشبكة والخادم' : 'Server & Network Info' }}
                </h4>
                <div class="space-y-2.5 text-xs">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                        <span class="text-slate-500">{{ app()->getLocale() === 'ar' ? 'حالة النظام' : 'Engine Status' }}</span>
                        <span class="font-bold text-emerald-600 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            {{ app()->getLocale() === 'ar' ? 'يعمل بنجاح' : 'Online' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                        <span class="text-slate-500">{{ app()->getLocale() === 'ar' ? 'بيئة التشغيل' : 'Environment' }}</span>
                        <span class=" font-bold text-slate-800">Production Mode</span>
                    </div>
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                        <span class="text-slate-500">PHP Version</span>
                        <span class=" text-slate-700">{{ phpversion() }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Laravel Framework</span>
                        <span class=" text-slate-700">{{ app()->version() }}</span>
                    </div>
                </div>
            </div>

            <!-- Fast link to Account Profile -->
            <div class="bg-gradient-to-br from-ocean to-ocean-700 rounded-2xl p-5 text-white shadow-md">
                <h4 class="font-bold text-sm">{{ __('safi.account_settings') }}</h4>
                <p class="text-xs text-ocean-100 mt-1">
                    {{ app()->getLocale() === 'ar' ? 'تحديث كلمة المرور ومعلومات البريد الإلكتروني للمسؤول.' : 'Update administrator password, email, and personal preferences.' }}
                </p>
                <div class="mt-4">
                    <a href="{{ route('profile.edit') }}" class="inline-block px-4 py-2 bg-white text-ocean text-xs font-bold rounded-xl shadow-sm hover:bg-ivory transition">
                        {{ __('safi.account_settings') }} →
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

