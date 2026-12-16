<x-app-layout>
    <x-slot name="header">
        {{ __('safi.account_settings') }}
    </x-slot>

    <!-- Top Appliance Header Card (Matching Settings page & FaceAttend) -->
    <div class="mb-6 p-6 rounded-2xl bg-white border border-slate-200/80 shadow-sm">
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-[#0b5497] text-white flex items-center justify-center shadow-md">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-xl font-black text-slate-900">{{ __('safi.account_settings') }}</h2>
                    <p class="text-xs text-slate-500 font-medium">{{ app()->getLocale() === 'ar' ? 'إدارة بيانات حساب المسؤول وكلمة المرور' : 'Manage administrator profile credentials and security' }}</p>
                </div>
            </div>

            <span class="text-xs font-extrabold text-[#0b5497]">
                {{ Auth::user()->name }} ({{ Auth::user()->email }})
            </span>
        </div>
    </div>

    <!-- Main Profile Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Forms Column -->
        <div class="lg:col-span-2 space-y-6">
            <!-- 1. Profile Information -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
                <h3 class="text-base font-bold text-slate-900 mb-4 pb-3 border-b border-slate-100 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#0b5497]"></span>
                    {{ app()->getLocale() === 'ar' ? 'معلومات الحساب والمسؤول' : 'Profile Information' }}
                </h3>

                <form method="post" action="{{ route('profile.update') }}" class="space-y-4">
                    @csrf
                    @method('patch')

                    <div>
                        <label class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                            {{ app()->getLocale() === 'ar' ? 'اسم المسؤول' : 'Administrator Name' }}
                        </label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full text-sm rounded-xl border-slate-300 focus:border-[#0b5497] focus:ring-[#0b5497] shadow-sm" />
                        <x-input-error class="mt-1" :messages="$errors->get('name')" />
                    </div>

                    <div>
                        <label class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                            {{ app()->getLocale() === 'ar' ? 'البريد الإلكتروني' : 'Email Address' }}
                        </label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full text-sm rounded-xl border-slate-300 focus:border-[#0b5497] focus:ring-[#0b5497] shadow-sm" />
                        <x-input-error class="mt-1" :messages="$errors->get('email')" />
                    </div>

                    <div class="pt-2 flex items-center justify-between">
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0b5497] hover:bg-[#073b6b] text-xs font-bold text-white shadow-md transition">
                            {{ __('safi.save') }}
                        </button>

                        @if (session('status') === 'profile-updated')
                            <span class="text-xs font-bold text-emerald-600">✓ {{ app()->getLocale() === 'ar' ? 'تم الحفظ بنجاح' : 'Saved successfully' }}</span>
                        @endif
                    </div>
                </form>
            </div>

            <!-- 2. Update Password -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
                <h3 class="text-base font-bold text-slate-900 mb-4 pb-3 border-b border-slate-100 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#0b5497]"></span>
                    {{ app()->getLocale() === 'ar' ? 'تحديث كلمة المرور' : 'Update Password' }}
                </h3>

                <form method="post" action="{{ route('password.update') }}" class="space-y-4">
                    @csrf
                    @method('put')

                    <div>
                        <label class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                            {{ app()->getLocale() === 'ar' ? 'كلمة المرور الحالية' : 'Current Password' }}
                        </label>
                        <input type="password" name="current_password" required class="w-full text-sm rounded-xl border-slate-300 focus:border-[#0b5497] focus:ring-[#0b5497] shadow-sm" />
                        <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-1" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                                {{ app()->getLocale() === 'ar' ? 'كلمة المرور الجديدة' : 'New Password' }}
                            </label>
                            <input type="password" name="password" required class="w-full text-sm rounded-xl border-slate-300 focus:border-[#0b5497] focus:ring-[#0b5497] shadow-sm" />
                            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-1" />
                        </div>

                        <div>
                            <label class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                                {{ app()->getLocale() === 'ar' ? 'تأكيد كلمة المرور' : 'Confirm Password' }}
                            </label>
                            <input type="password" name="password_confirmation" required class="w-full text-sm rounded-xl border-slate-300 focus:border-[#0b5497] focus:ring-[#0b5497] shadow-sm" />
                            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-1" />
                        </div>
                    </div>

                    <div class="pt-2 flex items-center justify-between">
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0b5497] hover:bg-[#073b6b] text-xs font-bold text-white shadow-md transition">
                            {{ app()->getLocale() === 'ar' ? 'تغيير كلمة المرور' : 'Update Password' }}
                        </button>

                        @if (session('status') === 'password-updated')
                            <span class="text-xs font-bold text-emerald-600">✓ {{ app()->getLocale() === 'ar' ? 'تم تحديث كلمة المرور' : 'Password updated successfully' }}</span>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <!-- Sidebar Info Column (Identical to Settings page structure) -->
        <div class="space-y-4">
            <!-- Account Overview Box -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                <h4 class="text-xs font-bold uppercase text-slate-500 tracking-wider mb-3">
                    {{ app()->getLocale() === 'ar' ? 'بيانات المسؤول الحالية' : 'Active Admin Details' }}
                </h4>
                <div class="space-y-3 text-xs">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                        <span class="text-slate-500">{{ app()->getLocale() === 'ar' ? 'الاسم' : 'Name' }}</span>
                        <span class="font-bold text-slate-800">{{ $user->name }}</span>
                    </div>
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                        <span class="text-slate-500">{{ app()->getLocale() === 'ar' ? 'البريد الإلكتروني' : 'Email' }}</span>
                        <span class="font-bold text-[#0b5497]">{{ $user->email }}</span>
                    </div>
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                        <span class="text-slate-500">{{ app()->getLocale() === 'ar' ? 'الدور والصلاحية' : 'Role' }}</span>
                        <span class="font-bold text-slate-800">Super Administrator</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">{{ app()->getLocale() === 'ar' ? 'حالة الحساب' : 'Account Status' }}</span>
                        <span class="font-bold text-emerald-600 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            {{ app()->getLocale() === 'ar' ? 'نشط' : 'Active' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Fast Link back to System Settings -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                <h4 class="font-bold text-sm text-slate-900">{{ __('safi.settings') }}</h4>
                <p class="text-xs text-slate-500 mt-1">
                    {{ app()->getLocale() === 'ar' ? 'التحكم باسم المنصة، العملة الافتراضية، وخيارات النظام.' : 'Control application branding, default currency, and system settings.' }}
                </p>
                <div class="mt-4">
                    <a href="{{ route('settings.index') }}" class="inline-block px-4 py-2 border border-slate-300 text-slate-700 text-xs font-bold rounded-xl hover:bg-slate-50 transition">
                        {{ __('safi.settings') }} →
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
