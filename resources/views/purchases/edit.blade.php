<x-app-layout>
    <x-slot name="header">
        {{ __('safi.edit') }}: {{ $purchase->item }}
    </x-slot>

    <div class="max-w-2xl mx-auto bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
        <form method="POST" action="{{ route('purchases.update', $purchase) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="item" class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                    {{ __('safi.purchase_item') }} <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="item" id="item" value="{{ old('item', $purchase->item) }}" required class="w-full text-sm rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F] shadow-sm" />
                @error('item') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="price" class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                        {{ __('safi.purchase_price') }} <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" step="0.001" name="price" id="price" value="{{ old('price', $purchase->price) }}" required class="w-full text-sm rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F] shadow-sm " />
                    @error('price') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="from_party_id" class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                        {{ __('safi.supplier') }} <span class="text-rose-500">*</span>
                    </label>
                    <select name="from_party_id" id="from_party_id" required class="w-full text-sm rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F] shadow-sm">
                        @foreach($parties as $p)
                            <option value="{{ $p->id }}" {{ old('from_party_id', $purchase->from_party_id) == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                        @endforeach
                    </select>
                    @error('from_party_id') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="representative" class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                    {{ app()->getLocale() === 'ar' ? 'اسم المندوب' : 'Representative' }}
                </label>
                <input type="text" name="representative" id="representative" value="{{ old('representative', $purchase->representative ?? $purchase->invoice?->representative) }}" placeholder="{{ app()->getLocale() === 'ar' ? 'اكتب اسم المندوب إن وجد...' : 'Representative name...' }}" class="w-full text-sm rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F] shadow-sm" />
                @error('representative') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="date" class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                        {{ __('safi.date') }} <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" name="date" id="date" value="{{ old('date', $purchase->date->format('Y-m-d')) }}" required class="w-full text-sm rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F] shadow-sm" />
                    @error('date') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="status" class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                        {{ __('safi.status') }} <span class="text-rose-500">*</span>
                    </label>
                    <select name="status" id="status" required class="w-full text-sm rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F] shadow-sm">
                        <option value="pending" {{ old('status', $purchase->status->value) === 'pending' ? 'selected' : '' }}>{{ __('safi.status_pending') }}</option>
                        <option value="done" {{ old('status', $purchase->status->value) === 'done' ? 'selected' : '' }}>{{ __('safi.status_done') }}</option>
                    </select>
                    @error('status') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                </div>
            </div>

            @php
                $hasTreasury = old('deduct_from_treasury', $treasuryTransaction !== null ? '1' : null);
                $initialMethod = old('treasury_payment_method', $treasuryTransaction?->payment_method ?? 'cash');
            @endphp
            <div class="p-3 bg-ocean-50/70 border border-ocean-200/80 rounded-xl" x-data="{ deductMethod: '{{ $initialMethod }}' }">
                <label class="inline-flex items-center gap-2 cursor-pointer mb-2">
                    <input type="checkbox" name="deduct_from_treasury" value="1" {{ $hasTreasury ? 'checked' : '' }} class="rounded border-slate-300 text-[#66001F] focus:ring-[#66001F]">
                    <span class="text-xs font-bold text-[#66001F]">
                        {{ __('safi.deduct_from_treasury') }} (خصم/تسجيل الدفعة من الصندوق)
                    </span>
                </label>

                <div class="grid grid-cols-2 gap-2 mt-2 pt-2 border-t border-ocean-200/60">
                    <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700">
                        <input type="radio" name="treasury_payment_method" value="cash" x-model="deductMethod" class="text-[#66001F]">
                        <span>💵 {{ __('safi.cash') }}</span>
                    </label>
                    <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700">
                        <input type="radio" name="treasury_payment_method" value="cheque" x-model="deductMethod" class="text-[#66001F]">
                        <span>📝 {{ __('safi.cheque') }}</span>
                    </label>
                </div>

                <div x-show="deductMethod === 'cheque'" class="mt-2 pt-2 grid grid-cols-2 gap-2" {!! $initialMethod !== 'cheque' ? 'style="display:none;"' : '' !!}>
                    <div>
                        <input type="text" name="treasury_cheque_number" value="{{ old('treasury_cheque_number', $treasuryTransaction?->cheque_number) }}" placeholder="رقم الشيك الصادر" class="w-full text-xs rounded-xl border-slate-300">
                        @error('treasury_cheque_number') <p class="mt-1 text-[11px] text-rose-600 font-semibold">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <input type="date" name="treasury_cheque_due_date" value="{{ old('treasury_cheque_due_date', $treasuryTransaction?->cheque_due_date ? (is_string($treasuryTransaction->cheque_due_date) ? $treasuryTransaction->cheque_due_date : $treasuryTransaction->cheque_due_date->format('Y-m-d')) : date('Y-m-d')) }}" class="w-full text-xs rounded-xl border-slate-300">
                        @error('treasury_cheque_due_date') <p class="mt-1 text-[11px] text-rose-600 font-semibold">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="notes" class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                        {{ app()->getLocale() === 'ar' ? 'ملاحظة القطعة / الصنف' : 'Item Note' }}
                    </label>
                    <textarea name="notes" id="notes" rows="2" placeholder="{{ app()->getLocale() === 'ar' ? 'ملاحظة خاصة بهذا الصنف فقط...' : 'Note for this item only...' }}" class="w-full text-sm rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F] shadow-sm">{{ old('notes', $purchase->notes) }}</textarea>
                    @error('notes') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="invoice_notes" class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                        {{ app()->getLocale() === 'ar' ? 'ملاحظات الفاتورة العامة' : 'Invoice General Notes' }}
                    </label>
                    <textarea name="invoice_notes" id="invoice_notes" rows="2" placeholder="{{ app()->getLocale() === 'ar' ? 'ملاحظات عامة حول الفاتورة ككل...' : 'General invoice notes...' }}" class="w-full text-sm rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F] shadow-sm">{{ old('invoice_notes', $purchase->invoice?->notes) }}</textarea>
                    @error('invoice_notes') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                <a href="{{ route('purchases.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50">
                    {{ __('safi.cancel') }}
                </a>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#66001F] hover:bg-[#52001A] text-xs font-bold text-white shadow-sm transition">
                    {{ __('safi.save') }}
                </button>
            </div>
        </form>
    </div>
</x-app-layout>

