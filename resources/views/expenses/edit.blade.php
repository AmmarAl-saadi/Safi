<x-app-layout>
    <x-slot name="header">
        {{ __('safi.edit') }}: {{ $expense->title }}
    </x-slot>

    <div class="max-w-2xl mx-auto bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
        <form method="POST" action="{{ route('expenses.update', $expense) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="title" class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                    {{ __('safi.expense_title') }} <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="title" id="title" value="{{ old('title', $expense->title) }}" required class="w-full text-sm rounded-xl border-slate-300 focus:border-[#0b5497] focus:ring-[#0b5497] shadow-sm" />
                @error('title') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="amount" class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                        {{ __('safi.amount') }} <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" step="0.001" name="amount" id="amount" value="{{ old('amount', $expense->amount) }}" required class="w-full text-sm rounded-xl border-slate-300 focus:border-[#0b5497] focus:ring-[#0b5497] shadow-sm " />
                    @error('amount') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="date" class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                        {{ __('safi.date') }} <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" name="date" id="date" value="{{ old('date', $expense->date->format('Y-m-d')) }}" required class="w-full text-sm rounded-xl border-slate-300 focus:border-[#0b5497] focus:ring-[#0b5497] shadow-sm" />
                    @error('date') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="notes" class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                    {{ __('safi.notes') }}
                </label>
                <textarea name="notes" id="notes" rows="3" class="w-full text-sm rounded-xl border-slate-300 focus:border-[#0b5497] focus:ring-[#0b5497] shadow-sm">{{ old('notes', $expense->notes) }}</textarea>
                @error('notes') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                <a href="{{ route('expenses.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50">
                    {{ __('safi.cancel') }}
                </a>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0b5497] hover:bg-[#073b6b] text-xs font-bold text-white shadow-sm transition">
                    {{ __('safi.save') }}
                </button>
            </div>
        </form>
    </div>
</x-app-layout>

