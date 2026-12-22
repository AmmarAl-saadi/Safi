<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <!-- Email Address -->
        <div>
            <label for="email" class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                {{ app()->getLocale() === 'ar' ? 'البريد الإلكتروني' : 'Email Address' }}
            </label>
            <input id="email" class="block w-full rounded-xl border-slate-300 shadow-sm focus:border-ocean focus:ring-ocean text-sm" type="email" name="email" value="{{ old('email', 'admin@safi.test') }}" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <label for="password" class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                {{ app()->getLocale() === 'ar' ? 'كلمة المرور' : 'Password' }}
            </label>
            <input id="password" class="block w-full rounded-xl border-slate-300 shadow-sm focus:border-ocean focus:ring-ocean text-sm"
                            type="password"
                            name="password"
                            value="password"
                            required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="flex items-center justify-between text-sm">
            <label for="remember_me" class="inline-flex items-center gap-2">
                <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-ocean shadow-sm focus:ring-ocean" name="remember">
                <span class="text-xs text-slate-600">{{ app()->getLocale() === 'ar' ? 'تذكرني' : 'Remember me' }}</span>
            </label>
        </div>

        <div class="pt-2">
            <button type="submit" class="w-full inline-flex justify-center items-center px-4 py-3 bg-[#66001F] hover:bg-[#52001A] text-white text-sm font-bold rounded-xl shadow-md transition duration-150">
                {{ __('safi.login') }}
            </button>
        </div>
    </form>
</x-guest-layout>
