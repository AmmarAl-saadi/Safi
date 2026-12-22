<x-app-layout>
    <x-slot name="header">
        {{ __('safi.edit') }}: {{ $party->name }}
    </x-slot>

    <div class="max-w-2xl mx-auto bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
        <form method="POST" action="{{ route('parties.update', $party) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                    {{ __('safi.party_name') }} <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="name" id="name" value="{{ old('name', $party->name) }}" required class="w-full text-sm rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F] shadow-sm" />
                @error('name') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="phone" class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                    {{ __('safi.party_phone') }}
                </label>
                <input type="text" name="phone" id="phone" value="{{ old('phone', $party->phone) }}" dir="ltr" class="w-full text-sm rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F] shadow-sm  text-start" />
                @error('phone') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="notes" class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                    {{ __('safi.notes') }}
                </label>
                <textarea name="notes" id="notes" rows="3" class="w-full text-sm rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F] shadow-sm">{{ old('notes', $party->notes) }}</textarea>
                @error('notes') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                <a href="{{ route('parties.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50">
                    {{ __('safi.cancel') }}
                </a>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#66001F] hover:bg-[#52001A] text-xs font-bold text-white shadow-sm transition">
                    {{ __('safi.save') }}
                </button>
            </div>
        </form>
    </div>
</x-app-layout>

