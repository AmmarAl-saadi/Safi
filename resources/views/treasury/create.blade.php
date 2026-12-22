<x-app-layout>
    <x-slot name="header">
        {{ __('safi.new_treasury_transaction') }}
    </x-slot>

    <div class="max-w-2xl mx-auto" x-data="{ method: 'cash', type: 'in' }">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <h2 class="text-base font-black text-slate-800 mb-6 pb-4 border-b border-slate-100 flex items-center justify-between">
                <span>{{ __('safi.new_treasury_transaction') }}</span>
                <a href="{{ route('treasury.index') }}" class="text-xs text-slate-500 hover:text-slate-800 font-bold">
                    {{ __('safi.cancel') }}
                </a>
            </h2>

            <form method="POST" action="{{ route('treasury.store') }}" class="space-y-5">
                @csrf

                <!-- Transaction Type (Deposit / Withdrawal) -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        {{ __('safi.transaction_type') }}
                    </label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="cursor-pointer">
                            <input type="radio" name="type" value="in" x-model="type" class="sr-only" checked>
                            <div class="p-3.5 rounded-xl border-2 text-center transition font-bold text-xs flex items-center justify-center"
                                 :class="type === 'in' ? 'border-emerald-600 bg-emerald-50 text-emerald-800' : 'border-slate-200 text-slate-600 hover:bg-slate-50'">
                                <span>{{ __('safi.deposit') }}</span>
                            </div>
                        </label>

                        <label class="cursor-pointer">
                            <input type="radio" name="type" value="out" x-model="type" class="sr-only">
                            <div class="p-3.5 rounded-xl border-2 text-center transition font-bold text-xs flex items-center justify-center"
                                 :class="type === 'out' ? 'border-rose-600 bg-rose-50 text-rose-800' : 'border-slate-200 text-slate-600 hover:bg-slate-50'">
                                <span>{{ __('safi.withdraw') }}</span>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Category -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        {{ __('safi.category') }}
                    </label>
                    <select name="category" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]">
                        <option value="manual">{{ app()->getLocale() === 'ar' ? 'رأس مال أولي / تغذية الصندوق' : 'Initial Capital / Cash Inflow' }}</option>
                        <option value="purchase">{{ app()->getLocale() === 'ar' ? 'سحب لشراء بضاعة' : 'Purchase Outflow' }}</option>
                        <option value="sale">{{ app()->getLocale() === 'ar' ? 'إيداع أرباح أو مبيعات' : 'Sales / Profit Inflow' }}</option>
                        <option value="other">{{ app()->getLocale() === 'ar' ? 'أخرى' : 'Other' }}</option>
                    </select>
                </div>

                <!-- Title / Purpose -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        {{ __('safi.source_or_purpose') }}
                    </label>
                    <input type="text" name="title" required placeholder="{{ app()->getLocale() === 'ar' ? 'مثال: سحب نقدي لشراء شاشات، أو إيداع دفعة كاش من مبيعات...' : 'e.g., Cash withdrawal for inventory' }}" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]">
                </div>

                <!-- Amount & Date -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            {{ __('safi.amount') }} (د.أ)
                        </label>
                        <input type="number" step="0.001" min="0.001" name="amount" required placeholder="0.000" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            {{ __('safi.date') }}
                        </label>
                        <input type="date" name="date" required value="{{ date('Y-m-d') }}" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]">
                    </div>
                </div>

                <!-- Payment Method (Cash / Cheque) -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        {{ __('safi.payment_method') }}
                    </label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="cursor-pointer">
                            <input type="radio" name="payment_method" value="cash" x-model="method" class="sr-only" checked>
                            <div class="p-3.5 rounded-xl border-2 text-center transition font-bold text-xs flex items-center justify-center gap-2"
                                 :class="method === 'cash' ? 'border-[#66001F] bg-ocean-50 text-[#66001F]' : 'border-slate-200 text-slate-600 hover:bg-slate-50'">
                                💵 <span>{{ __('safi.cash') }}</span>
                            </div>
                        </label>

                        <label class="cursor-pointer">
                            <input type="radio" name="payment_method" value="cheque" x-model="method" class="sr-only">
                            <div class="p-3.5 rounded-xl border-2 text-center transition font-bold text-xs flex items-center justify-center gap-2"
                                 :class="method === 'cheque' ? 'border-[#66001F] bg-ocean-50 text-[#66001F]' : 'border-slate-200 text-slate-600 hover:bg-slate-50'">
                                📝 <span>{{ __('safi.cheque') }}</span>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Cheque Details (Only shown if Cheque is selected) -->
                <div x-show="method === 'cheque'" x-transition class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                {{ __('safi.cheque_number') }}
                            </label>
                            <input type="text" name="cheque_number" placeholder="مثال: CHQ-981240" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                {{ __('safi.cheque_due_date') }}
                            </label>
                            <input type="date" name="cheque_due_date" value="{{ date('Y-m-d') }}" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            {{ __('safi.status') }}
                        </label>
                        <select name="status" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]">
                            <option value="pending">{{ __('safi.under_collection') }} (شيك مؤجل برسم التحصيل)</option>
                            <option value="completed">{{ __('safi.collected') }} (تم صرفه وإيداعه فوراً في الصندوق)</option>
                        </select>
                    </div>
                </div>

                <!-- Hidden status for cash default -->
                <input type="hidden" name="status" value="completed" x-bind:disabled="method === 'cheque'">

                <!-- Notes -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        {{ __('safi.notes') }}
                    </label>
                    <textarea name="notes" rows="2" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]"></textarea>
                </div>

                <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                    <a href="{{ route('treasury.index') }}" class="px-4 py-2.5 text-xs font-bold text-slate-600 hover:text-slate-800 transition">
                        {{ __('safi.cancel') }}
                    </a>
                    <button type="submit" class="px-6 py-2.5 bg-[#66001F] hover:bg-[#52001A] text-white text-xs font-bold rounded-xl shadow-md transition">
                        {{ __('safi.save') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>

