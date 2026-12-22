<x-app-layout>
    <x-slot name="header">
        {{ app()->getLocale() === 'ar' ? 'فاتورة شراء' : 'Purchase Invoice' }} {{ $invoice->invoice_no }}
    </x-slot>

    <div class="max-w-3xl mx-auto">
        <!-- Receipt Card -->
        <div id="invoice-receipt" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <!-- Invoice Header -->
            <div class="p-6 border-b border-slate-100 bg-slate-50/60 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-lg font-black text-slate-900">
                            {{ app()->getLocale() === 'ar' ? 'فاتورة شراء' : 'Purchase Invoice' }}
                        </span>
                        <span class="px-2 py-0.5 rounded-lg bg-[#66001F] text-white text-xs font-black tracking-wide">
                            {{ $invoice->invoice_no }}
                        </span>
                    </div>

                    <p class="text-xs text-slate-500 mt-2">
                        {{ __('safi.supplier') }}:
                        @if($invoice->fromParty)
                            <a href="{{ route('parties.show', $invoice->fromParty) }}" class="font-bold text-slate-800 hover:text-[#66001F] hover:underline">
                                {{ $invoice->fromParty->name }}
                            </a>
                        @else
                            <span class="font-bold text-slate-400">—</span>
                        @endif
                        @if($invoice->representative)
                            <span class="inline-block mx-1 text-slate-300">|</span>
                            <span>{{ app()->getLocale() === 'ar' ? 'المندوب:' : 'Rep:' }}</span>
                            <span class="font-bold text-slate-800">{{ $invoice->representative }}</span>
                        @endif
                    </p>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ __('safi.date') }}:
                        <span class="font-bold text-slate-800">{{ $invoice->date->format('Y-m-d') }}</span>
                    </p>
                    @if($invoice->notes)
                        <p class="text-xs text-slate-500 mt-0.5 max-w-md">
                            {{ __('safi.notes') }}:
                            <span class="font-semibold text-slate-700">{{ $invoice->notes }}</span>
                        </p>
                    @endif
                </div>

                <div class="flex flex-col items-start sm:items-end gap-1.5">
                    <x-badge :status="$pieces->first()?->status ?? 'done'" />

                    @php($payment = $invoice->purchasePayment())
                    @if($payment && $payment->isCheque())
                        <span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-bold bg-ocean-50 text-ocean-700 border border-ocean-200">
                            📝 {{ __('safi.paid_via_cheque') }} #{{ $payment->cheque_number }}
                        </span>
                    @elseif($payment && $payment->isCliq())
                        <span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                            ⚡ {{ __('safi.paid_via_cliq') }}
                        </span>
                    @elseif($payment && $payment->isCredit())
                        <span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                            ⏳ {{ __('safi.paid_via_credit') }}
                        </span>
                    @elseif($payment)
                        <span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                            💵 {{ __('safi.paid_via_cash') }}
                        </span>
                    @endif
                </div>
            </div>

            <!-- Invoice Lines -->
            <div class="overflow-x-auto">
                <table class="w-full text-xs border-collapse">
                    <thead>
                        <tr style="background-color: #7F0A2B !important;" class="text-white font-black text-center">
                            <th style="background-color: #7F0A2B !important; color: #ffffff !important; padding: 10px 12px !important;" class="w-12 border-r border-white/20">#</th>
                            <th style="background-color: #7F0A2B !important; color: #ffffff !important; padding: 10px 12px !important;" class="text-start border-r border-white/20">
                                {{ app()->getLocale() === 'ar' ? 'اسم الصنف' : 'Item' }}
                            </th>
                            <th style="background-color: #7F0A2B !important; color: #ffffff !important; padding: 10px 12px !important;" class="border-r border-white/20">
                                {{ app()->getLocale() === 'ar' ? 'الكمية' : 'Qty' }}
                            </th>
                            <th style="background-color: #7F0A2B !important; color: #ffffff !important; padding: 10px 12px !important;" class="border-r border-white/20">
                                {{ app()->getLocale() === 'ar' ? 'سعر الوحدة' : 'Unit Price' }}
                            </th>
                            <th style="background-color: #7F0A2B !important; color: #ffffff !important; padding: 10px 12px !important;" class="text-start border-r border-white/20 min-w-[140px]">
                                {{ __('safi.notes') }}
                            </th>
                            <th style="background-color: #7F0A2B !important; color: #ffffff !important; padding: 10px 12px !important;">
                                {{ app()->getLocale() === 'ar' ? 'الإجمالي' : 'Amount' }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($invoice->lines() as $index => $line)
                            <tr class="hover:bg-ocean-50/20">
                                <td class="px-3 py-3 text-center text-slate-400 font-bold">{{ $index + 1 }}</td>
                                <td class="px-3 py-3 font-bold text-slate-900">{{ $line['item'] }}</td>
                                <td class="px-3 py-3 text-center">
                                    <span class="inline-flex items-center justify-center min-w-[2.5rem] px-2 py-1 rounded-lg bg-ocean-50 border border-ocean-200 text-ocean-700 font-black">
                                        {{ $line['quantity'] }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-center font-semibold text-slate-700">{{ format_money($line['unit_price']) }}</td>
                                <td class="px-3 py-3 text-start text-xs text-slate-600">
                                    @if(!empty($line['notes']))
                                        <div class="p-1 rounded bg-slate-50 border border-slate-200/80 text-[11px] text-slate-700 leading-relaxed break-words">
                                            {{ $line['notes'] }}
                                        </div>
                                    @else
                                        <span class="text-slate-300 font-normal">—</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-center font-black text-slate-900">{{ format_money($line['amount']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Totals -->
            <div class="p-6 border-t border-slate-100 flex justify-end">
                <div class="w-full max-w-xs space-y-2">
                    <div class="flex items-center justify-between text-xs py-1">
                        <span class="font-bold text-slate-600">{{ app()->getLocale() === 'ar' ? 'المجموع الفرعي' : 'Subtotal' }}</span>
                        <span class="font-bold text-slate-800">{{ format_money($invoice->subtotal) }}</span>
                    </div>

                    @if((float) $invoice->discount_total > 0)
                        <div class="flex items-center justify-between text-xs py-1">
                            <span class="font-bold text-slate-600">{{ app()->getLocale() === 'ar' ? 'الخصم' : 'Discount' }}</span>
                            <span class="font-bold text-rose-600">- {{ format_money($invoice->discount_total) }}</span>
                        </div>
                    @endif

                    @if((float) $invoice->tax_total > 0)
                        <div class="flex items-center justify-between text-xs py-1">
                            <span class="font-bold text-slate-600">{{ app()->getLocale() === 'ar' ? 'الضريبة' : 'Tax' }}</span>
                            <span class="font-bold text-slate-800">+ {{ format_money($invoice->tax_total) }}</span>
                        </div>
                    @endif

                    <div class="flex items-center justify-between pt-2 border-t border-slate-200">
                        <span class="font-black text-slate-800 text-sm">
                            {{ app()->getLocale() === 'ar' ? 'الإجمالي الكلي (JD)' : 'Grand Total (JD)' }}
                        </span>
                        <span class="text-base font-black text-[#66001F]">{{ format_money($invoice->grand_total) }}</span>
                    </div>
                </div>
            </div>

            <!-- Stock Summary -->
            <div class="px-6 pb-4 grid grid-cols-3 gap-3">
                <div class="text-center py-3 bg-slate-50 rounded-xl border border-slate-100">
                    <span class="text-[11px] font-semibold text-slate-500 block">{{ app()->getLocale() === 'ar' ? 'إجمالي القطع' : 'Total Pieces' }}</span>
                    <span class="text-lg font-black text-slate-800">{{ $pieces->count() }}</span>
                </div>
                <div class="text-center py-3 bg-emerald-50 rounded-xl border border-emerald-100">
                    <span class="text-[11px] font-semibold text-emerald-700 block">{{ __('safi.in_stock') }}</span>
                    <span class="text-lg font-black text-emerald-700">{{ $inStockCount }}</span>
                </div>
                <div class="text-center py-3 bg-slate-50 rounded-xl border border-slate-100">
                    <span class="text-[11px] font-semibold text-slate-500 block">{{ __('safi.sold') }}</span>
                    <span class="text-lg font-black text-slate-600">{{ $pieces->count() - $inStockCount }}</span>
                </div>
            </div>

            <!-- Sales of this invoice -->
            @if($salesByCustomer->isNotEmpty())
                <div class="px-6 pb-6">
                    <h3 class="text-xs font-black text-slate-600 uppercase tracking-wider mb-2">
                        {{ app()->getLocale() === 'ar' ? 'مبيعات هذه الفاتورة' : 'Sales From This Invoice' }}
                    </h3>
                    <div class="overflow-x-auto rounded-xl border border-slate-100">
                        <table class="w-full text-xs">
                            <thead class="bg-slate-50 text-slate-500 font-bold">
                                <tr>
                                    <th class="px-3 py-2 text-start">{{ __('safi.customer') }}</th>
                                    <th class="px-3 py-2 text-center">{{ app()->getLocale() === 'ar' ? 'القطع المباعة' : 'Pieces' }}</th>
                                    <th class="px-3 py-2 text-center">{{ __('safi.sale_price') }}</th>
                                    <th class="px-3 py-2 text-center">{{ app()->getLocale() === 'ar' ? 'الربح' : 'Profit' }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($salesByCustomer as $sale)
                                    <tr>
                                        <td class="px-3 py-2 font-bold text-slate-800">{{ $sale['customer']->name ?? '—' }}</td>
                                        <td class="px-3 py-2 text-center font-black text-slate-700">{{ $sale['quantity'] }}</td>
                                        <td class="px-3 py-2 text-center font-bold text-slate-800">{{ format_money($sale['revenue']) }}</td>
                                        @php($saleProfit = $sale['revenue'] - $sale['cost'])
                                        <td class="px-3 py-2 text-center font-black {{ $saleProfit >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                            ({{ $saleProfit >= 0 ? '+' : '' }}{{ format_money($saleProfit) }})
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <!-- Actions -->
        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 no-print">
            <a href="{{ route('purchases.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50">
                {{ __('safi.back') }}
            </a>

            <div class="flex items-center gap-2">
                @if($firstUnsold)
                    <a href="{{ route('sales.create', ['purchase_id' => $firstUnsold->id]) }}" class="px-4 py-2.5 rounded-xl bg-[#00c58a] hover:bg-[#00ad79] text-white text-xs font-bold shadow-sm transition">
                        {{ __('safi.sell_this_piece') }}
                    </a>
                @endif

                @if($pieces->isNotEmpty())
                    <a href="{{ route('purchases.edit', $pieces->first()->id) }}" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50">
                        {{ __('safi.edit') }}
                    </a>
                @endif

                <button type="button" onclick="window.print()" class="px-4 py-2.5 rounded-xl bg-[#66001F] hover:bg-[#52001A] text-white text-xs font-bold shadow-sm transition">
                    {{ app()->getLocale() === 'ar' ? 'طباعة الفاتورة' : 'Print Invoice' }}
                </button>
            </div>
        </div>
    </div>

    <style>
        @media print {
            .no-print,
            aside,
            header,
            nav {
                display: none !important;
            }

            body,
            .bg-\[\#FEFCEF\] {
                background: #ffffff !important;
            }

            #invoice-receipt {
                border: none !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                max-width: 100% !important;
            }
        }
    </style>
</x-app-layout>
