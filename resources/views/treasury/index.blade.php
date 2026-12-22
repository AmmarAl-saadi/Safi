<x-app-layout>
    <x-slot name="header">
        {{ __('safi.treasury') }}
    </x-slot>

    <!-- Top KPI Cards (Comprehensive Treasury Liquidity View) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <!-- 1. Main Cash Balance -->
        <div class="p-5 rounded-2xl bg-[#66001F] text-white border border-[#52001A] shadow-sm flex flex-col justify-between">
            <div>
                <span class="text-xs text-ocean-200 uppercase font-bold tracking-wider block">
                    {{ __('safi.treasury_balance') }}
                </span>
                <span class="text-2xl font-black mt-2 block tracking-tight">
                    {{ format_money($currentBalance) }}
                </span>
            </div>
            <div class="mt-3 text-[11px] text-ocean-100 flex items-center justify-between border-t border-white/10 pt-2 font-medium">
                <span>{{ __('safi.cash') }}</span>
                <span class="font-bold">{{ app()->getLocale() === 'ar' ? 'جاهز للشراء فوراً' : 'Ready to spend' }}</span>
            </div>
        </div>

        <!-- 2. Total Inflows (All cash & cleared entries in) -->
        <div class="p-5 rounded-2xl bg-white border border-slate-200 shadow-sm flex flex-col justify-between">
            <div>
                <span class="text-xs text-emerald-700 uppercase font-bold tracking-wider block">
                    {{ __('safi.treasury_total_inflows') }}
                </span>
                <span class="text-2xl font-black mt-2 block text-emerald-700 tracking-tight">
                    +{{ format_money($totalInflows) }}
                </span>
            </div>
            <div class="mt-3 text-[11px] text-slate-500 border-t border-slate-100 pt-2 font-medium flex items-center justify-between">
                <span>{{ app()->getLocale() === 'ar' ? 'مبيعات ورأس مال وإيرادات' : 'Sales, Capital & Incomes' }}</span>
                <span class="text-emerald-700 font-bold">📥</span>
            </div>
        </div>

        <!-- 3. Total Outflows (Purchases + Expenses + Withdrawals) -->
        <div class="p-5 rounded-2xl bg-white border border-slate-200 shadow-sm flex flex-col justify-between">
            <div>
                <span class="text-xs text-rose-700 uppercase font-bold tracking-wider block">
                    {{ __('safi.treasury_total_outflows') }}
                </span>
                <span class="text-2xl font-black mt-2 block text-rose-700 tracking-tight">
                    -{{ format_money($totalOutflows) }}
                </span>
            </div>
            <div class="mt-3 text-[11px] text-slate-500 border-t border-slate-100 pt-2 font-medium flex items-center justify-between">
                <span>{{ app()->getLocale() === 'ar' ? 'مشتريات: ' . format_money($purchasesOut) : 'Purchases: ' . format_money($purchasesOut) }}</span>
                <span class="text-rose-700 font-bold">📤</span>
            </div>
        </div>

        <!-- 4. Market Commitments (Pending Cheques In & Out) -->
        <div class="p-5 rounded-2xl bg-white border border-slate-200 shadow-sm flex flex-col justify-between">
            <div>
                <span class="text-xs text-ocean-700 uppercase font-bold tracking-wider block">
                    {{ __('safi.treasury_pending_commitments') }}
                </span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-2xl font-black text-slate-900 tracking-tight">
                        {{ format_money($pendingChequesIn - $pendingChequesOut) }}
                    </span>
                    <span class="text-[11px] font-bold text-slate-400">صافي</span>
                </div>
            </div>
            <div class="mt-3 text-[11px] text-slate-500 border-t border-slate-100 pt-2 font-medium flex items-center justify-between">
                <span class="text-amber-700 font-bold">لنا: {{ format_money($pendingChequesIn) }}</span>
                <span class="text-slate-300">|</span>
                <span class="text-ocean-700 font-bold">علينا: {{ format_money($pendingChequesOut) }}</span>
            </div>
        </div>
    </div>

    <!-- Actions & Filter Bar -->
    <div class="mb-6 space-y-4 no-print">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="text-base font-black text-slate-800">
                {{ __('safi.treasury_title') }}
            </h2>

            <a href="{{ route('treasury.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-[#66001F] hover:bg-[#52001A] text-white text-xs font-bold rounded-xl shadow-sm transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                {{ __('safi.new_treasury_transaction') }}
            </a>
        </div>

        <form method="GET" action="{{ route('treasury.index') }}" class="p-4 bg-white rounded-2xl border border-slate-200 shadow-sm grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">{{ __('safi.transaction_type') }}</label>
                <select name="type" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]">
                    <option value="">{{ __('safi.all') }}</option>
                    <option value="in" {{ $type === 'in' ? 'selected' : '' }}>{{ __('safi.deposit') }}</option>
                    <option value="out" {{ $type === 'out' ? 'selected' : '' }}>{{ __('safi.withdraw') }}</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">{{ __('safi.payment_method') }}</label>
                <select name="payment_method" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]">
                    <option value="">{{ __('safi.all') }}</option>
                    <option value="cash" {{ $paymentMethod === 'cash' ? 'selected' : '' }}>{{ __('safi.cash') }}</option>
                    <option value="cheque" {{ $paymentMethod === 'cheque' ? 'selected' : '' }}>{{ __('safi.cheque') }}</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">{{ __('safi.status') }}</label>
                <select name="status" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]">
                    <option value="">{{ __('safi.all') }}</option>
                    <option value="completed" {{ $status === 'completed' ? 'selected' : '' }}>{{ __('safi.collected') }}</option>
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>{{ __('safi.under_collection') }}</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">{{ __('safi.date') }}</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]" />
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 px-3 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-xl transition">
                    {{ __('safi.filter') }}
                </button>
                <a href="{{ route('treasury.index') }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold rounded-xl transition">
                    {{ __('safi.reset') }}
                </a>
            </div>
        </form>
    </div>

    <!-- Treasury Transactions Ledger Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-start">
                <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3 text-start">#</th>
                        <th class="px-4 py-3 text-start">{{ __('safi.date') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('safi.source_or_purpose') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('safi.transaction_type') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('safi.payment_method') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('safi.amount') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('safi.status') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('safi.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($transactions as $index => $item)
                        <tr class="hover:bg-slate-50/50">
                            <td class="px-4 py-3 text-slate-400">{{ $transactions->firstItem() + $index }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="font-bold text-slate-800 block text-xs leading-tight">{{ $item->date->format('Y-m-d') }}</span>
                                @if($item->created_at)
                                    <span class="text-[10px] text-slate-400 font-semibold block leading-tight mt-0.5">{{ $item->created_at->format('H:i') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-bold text-slate-900">
                                <div>{{ $item->title }}</div>
                                @if($item->notes)
                                    <div class="text-[11px] text-slate-400 font-normal mt-0.5">{{ $item->notes }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if($item->isIn())
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">
                                        <span>+</span> {{ __('safi.deposit') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800">
                                        <span>-</span> {{ __('safi.withdraw') }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if($item->isCash())
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700">
                                        {{ __('safi.cash') }}
                                    </span>
                                @else
                                    <div class="space-y-0.5">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-ocean-50 text-ocean-700 border border-ocean-200">
                                            {{ __('safi.cheque') }} #{{ $item->cheque_number }}
                                        </span>
                                        @if($item->cheque_due_date)
                                            <div class="text-[10px] text-slate-500">
                                                {{ app()->getLocale() === 'ar' ? 'استحقاق: ' : 'Due: ' }}{{ $item->cheque_due_date->format('Y-m-d') }}
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap font-black text-sm {{ $item->isIn() ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $item->isIn() ? '+' : '-' }}{{ format_money($item->amount) }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($item->isCompleted())
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        ✓ {{ __('safi.collected') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        ⏳ {{ __('safi.under_collection') }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-end whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    @if($item->isPending() && $item->isCheque())
                                        <form method="POST" action="{{ route('treasury.complete', $item) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold rounded-lg transition" title="{{ __('safi.mark_collected') }}">
                                                ✓ {{ __('safi.mark_collected') }}
                                            </button>
                                        </form>
                                    @endif

                                    <form method="POST" action="{{ route('treasury.destroy', $item) }}" onsubmit="return confirm('{{ __('safi.confirm_delete') }}');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600 rounded-lg hover:bg-slate-100 transition" title="{{ __('safi.delete') }}">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-12 text-center text-slate-400">
                                {{ __('safi.no_records') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transactions->hasPages())
            <div class="p-4 border-t border-slate-200 bg-slate-50">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>
</x-app-layout>

