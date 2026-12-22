<x-app-layout>
    <x-slot name="header">
        {{ __('safi.new_sale') }}
    </x-slot>

    <div class="max-w-2xl mx-auto bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm" x-data="{
        purchases: {{ json_encode($availablePurchases->map(fn($p) => ['id' => $p->id, 'price' => (float)$p->price, 'item' => $p->item, 'supplier' => $p->fromParty->name, 'date' => $p->date->format('Y-m-d')])) }},
        selectedPurchaseId: '{{ old('purchase_id', $prefillPurchaseId ?? '') }}',
        sellPrice: '{{ old('price', '') }}',
        get selectedPurchase() {
            return this.purchases.find(p => p.id == this.selectedPurchaseId);
        },
        get profit() {
            if (!this.selectedPurchase || !this.sellPrice) return null;
            return (parseFloat(this.sellPrice) || 0) - this.selectedPurchase.price;
        }
    }">
        <form method="POST" action="{{ route('sales.store') }}" class="space-y-4">
            @csrf

            <!-- Select In-Stock Purchase -->
            <div>
                <label for="purchase_id" class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                    {{ __('safi.select_purchase') }} <span class="text-rose-500">*</span>
                </label>
                <select name="purchase_id" id="purchase_id" x-model="selectedPurchaseId" required class="w-full text-sm rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F] shadow-sm">
                    <option value="">-- {{ __('safi.select_purchase') }} --</option>
                    @foreach($availablePurchases as $p)
                        <option value="{{ $p->id }}" {{ (old('purchase_id', $prefillPurchaseId) == $p->id) ? 'selected' : '' }}>
                            {{ $p->item }}@if($p->piece_total ?? 0) — {{ __('safi.piece') }} {{ $p->piece_position }}/{{ $p->piece_total }}@if($p->invoice) ({{ __('safi.invoice') }} {{ $p->invoice->invoice_no }})@endif @endif — ({{ __('safi.purchase_price') }}: {{ format_money($p->price) }} | {{ $p->fromParty->name }} | {{ $p->date->format('Y-m-d') }})
                        </option>
                    @endforeach
                </select>
                @error('purchase_id') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
            </div>

            <!-- Live Cost & Profit preview box -->
            <template x-if="selectedPurchase">
                <div class="p-4 bg-emerald-50/50 rounded-xl border border-emerald-100 flex items-center justify-between text-xs">
                    <div>
                        <span class="text-slate-500 block">{{ __('safi.purchase_price') }}:</span>
                        <span class="text-sm font-bold text-slate-800" x-text="selectedPurchase.price.toFixed(3) + ' JOD'"></span>
                    </div>
                    <div>
                        <span class="text-slate-500 block">{{ __('safi.date') }}:</span>
                        <span class=" text-slate-700" x-text="selectedPurchase.date"></span>
                    </div>
                    <div>
                        <span class="text-slate-500 block">{{ __('safi.piece_profit') }}:</span>
                        <span class="text-sm font-black" :class="profit >= 0 ? 'text-emerald-700' : 'text-rose-600'" x-text="profit !== null ? profit.toFixed(3) + ' JOD' : '-'"></span>
                    </div>
                </div>
            </template>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="price" class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                        {{ __('safi.sale_price') }} <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" step="0.001" name="price" id="price" x-model="sellPrice" value="{{ old('price') }}" required placeholder="0.000" class="w-full text-sm rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F] shadow-sm " />
                    @error('price') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="to_party_id" class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                        {{ __('safi.customer') }} <span class="text-rose-500">*</span>
                    </label>
                    <select name="to_party_id" id="to_party_id" required class="w-full text-sm rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F] shadow-sm">
                        <option value="">-- {{ __('safi.customer') }} --</option>
                        @foreach($parties as $p)
                            <option value="{{ $p->id }}" {{ old('to_party_id') == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                        @endforeach
                    </select>
                    @error('to_party_id') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="date" class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                        {{ __('safi.date') }} <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" name="date" id="date" value="{{ old('date', date('Y-m-d')) }}" required class="w-full text-sm rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F] shadow-sm" />
                    @error('date') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="status" class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                        {{ __('safi.status') }} <span class="text-rose-500">*</span>
                    </label>
                    <select name="status" id="status" required class="w-full text-sm rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F] shadow-sm">
                        <option value="pending" {{ old('status', 'pending') === 'pending' ? 'selected' : '' }}>{{ __('safi.status_pending') }}</option>
                        <option value="done" {{ old('status') === 'done' ? 'selected' : '' }}>{{ __('safi.status_done') }}</option>
                    </select>
                    @error('status') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="p-3 bg-emerald-50/70 border border-emerald-200/80 rounded-xl" x-data="{ depositMethod: 'cash' }">
                <label class="inline-flex items-center gap-2 cursor-pointer mb-2">
                    <input type="checkbox" name="deposit_to_treasury" value="1" checked class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span class="text-xs font-bold text-emerald-800">
                        {{ __('safi.deposit_to_treasury') }} (إيداع مبلغ البيع في الصندوق)
                    </span>
                </label>

                <div class="grid grid-cols-2 gap-2 mt-2 pt-2 border-t border-emerald-200/60">
                    <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700">
                        <input type="radio" name="treasury_payment_method" value="cash" x-model="depositMethod" checked class="text-[#66001F]">
                        <span>💵 {{ __('safi.cash') }}</span>
                    </label>
                    <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700">
                        <input type="radio" name="treasury_payment_method" value="cheque" x-model="depositMethod" class="text-[#66001F]">
                        <span>📝 {{ __('safi.cheque') }}</span>
                    </label>
                </div>

                <div x-show="depositMethod === 'cheque'" class="mt-2 pt-2 grid grid-cols-2 gap-2" style="display:none;">
                    <div>
                        <input type="text" name="treasury_cheque_number" value="{{ old('treasury_cheque_number') }}" placeholder="رقم الشيك" class="w-full text-xs rounded-xl border-slate-300">
                        @error('treasury_cheque_number') <p class="mt-1 text-[11px] text-rose-600 font-semibold">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <input type="date" name="treasury_cheque_due_date" value="{{ old('treasury_cheque_due_date', date('Y-m-d')) }}" class="w-full text-xs rounded-xl border-slate-300">
                        @error('treasury_cheque_due_date') <p class="mt-1 text-[11px] text-rose-600 font-semibold">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div>
                <label for="notes" class="block font-semibold text-xs text-slate-700 uppercase tracking-wider mb-1">
                    {{ __('safi.notes') }}
                </label>
                <textarea name="notes" id="notes" rows="3" class="w-full text-sm rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F] shadow-sm">{{ old('notes') }}</textarea>
                @error('notes') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                <a href="{{ route('sales.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50">
                    {{ __('safi.cancel') }}
                </a>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#66001F] hover:bg-[#52001A] text-xs font-bold text-white shadow-sm transition">
                    {{ __('safi.save') }}
                </button>
            </div>
        </form>
    </div>
</x-app-layout>

