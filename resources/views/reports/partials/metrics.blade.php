@props(['report', 'sections' => ['purchases', 'sales', 'expenses', 'incomes', 'employees']])

@php
    $showPurchases = in_array('purchases', $sections);
    $showSales = in_array('sales', $sections);
    $showExpenses = in_array('expenses', $sections);
    $showIncomes = in_array('incomes', $sections);
    $showEmployees = in_array('employees', $sections);
@endphp

<!-- Net Profit Formula Card (Solid FaceAttend Card, no gradients, no emojis) -->
<div class="net-profit-banner mb-6 p-5 rounded-2xl bg-[#66001F] text-white border border-[#52001A] shadow-sm">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <div class="text-xs font-bold uppercase tracking-wider text-ocean-200">
                {{ __('safi.net_profit_formula') }}
            </div>
            <div class="text-xs text-ocean-100 mt-1">
                {{ __('safi.net_profit_formula_desc') }}
            </div>
        </div>
        <div class="text-start md:text-end bg-[#52001A] p-3 px-5 rounded-xl border border-white/10">
            <span class="text-xs text-ocean-200 block font-semibold">{{ __('safi.net_profit') }}</span>
            <span class="text-2xl font-black tracking-tight text-white whitespace-nowrap">
                {!! format_money($report->netProfit) !!}
            </span>
        </div>
    </div>
</div>

<!-- Row 1: Core Performance Financial KPIs (4 Essential Cards) -->
<div class="kpi-row grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
    <x-stat-card 
        :title="__('safi.total_sales')" 
        :value="$report->totalSalesReceived" 
        :sub="__('safi.status_done')" />

    <x-stat-card 
        :title="__('safi.gross_profit')" 
        :value="$report->grossProfit" 
        :sub="'(المبيعات - التكلفة)'" />

    <x-stat-card 
        :title="__('safi.total_expenses')" 
        :value="$report->totalExpenses" 
        :sub="$report->otherIncome > 0 ? ('+ إيرادات أخرى: ' . format_money($report->otherIncome)) : __('safi.operating_expenses')" />

    <div class="bg-white rounded-2xl border-2 border-emerald-500/80 p-4 shadow-sm flex flex-col justify-between">
        <span class="block text-xs font-bold text-emerald-800 leading-normal pb-1" title="{{ __('safi.net_profit') }}">{{ __('safi.net_profit') }}</span>
        <div class="mt-2 text-xl font-black text-emerald-700 tracking-tight whitespace-nowrap overflow-hidden text-ellipsis">
            {!! format_money($report->netProfit) !!}
        </div>
        <div class="mt-1 text-[11px] font-bold text-emerald-600 whitespace-nowrap">
            {{ $report->netProfit >= 0 ? 'صافي أرباح محققة' : 'صافي خسارة' }}
        </div>
    </div>
</div>

<!-- Row 2: Daily Treasury Cash & Liquidity Strip -->
<div class="treasury-strip mb-6 p-4 rounded-2xl bg-slate-50 border border-slate-200 shadow-sm">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3 pb-2 border-b border-slate-200/80">
        <div class="flex items-center gap-3">
            <span class="text-xs font-black text-slate-800 uppercase tracking-wider">{{ __('safi.treasury_flow_in_period') }}</span>
            <div class="px-2.5 py-0.5 rounded-lg bg-[#66001F] text-white text-[11px] font-bold flex items-center gap-1 shadow-2xs">
                <span>{{ __('safi.treasury_balance') }}:</span>
                <span class="font-black">{!! format_money($report->currentTreasuryBalance) !!}</span>
            </div>
            <a href="{{ route('treasury.index') }}" class="text-[11px] text-[#66001F] hover:underline font-bold no-print hidden">({{ __('safi.treasury') }} &rarr;)</a>
        </div>
        <div class="text-[11px] text-slate-500 font-semibold flex items-center gap-3">
            <span>{{ __('safi.in_stock_count') }}: <strong class="text-slate-800">{{ $report->inStockCount }}</strong></span>
            <span>|</span>
            <span>{{ __('safi.in_stock_cost') }}: <strong class="text-slate-800">{!! format_money($report->inStockTotalCost) !!}</strong></span>
            @if($report->pendingSalesTotal > 0 || $report->pendingPurchasesTotal > 0)
                <span>|</span>
                <span class="text-amber-700">معلقات: {!! format_money($report->pendingSalesTotal) !!}</span>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="p-3 rounded-xl bg-white border border-slate-200 shadow-2xs">
            <span class="text-[11px] font-bold text-emerald-700 block">{{ __('safi.cash_in_period') }}</span>
            <span class="text-base font-black text-slate-900 mt-1 block">+{!! format_money($report->treasuryCashIn) !!}</span>
            <span class="text-[10px] text-slate-400">نقد فعلي دخل الصندوق</span>
        </div>

        <div class="p-3 rounded-xl bg-white border border-slate-200 shadow-2xs">
            <span class="text-[11px] font-bold text-ocean-700 block">{{ __('safi.cheques_in_period') }}</span>
            <span class="text-base font-black text-slate-900 mt-1 block">{!! format_money($report->treasuryChequesIn) !!}</span>
            <span class="text-[10px] text-slate-400">شيكات مقبوضة اليوم</span>
        </div>

        <div class="p-3 rounded-xl bg-white border border-slate-200 shadow-2xs">
            <span class="text-[11px] font-bold text-rose-700 block">{{ __('safi.cash_out_period') }}</span>
            <span class="text-base font-black text-slate-900 mt-1 block">-{!! format_money($report->treasuryCashOut) !!}</span>
            <span class="text-[10px] text-slate-400">نقد خرج (مشتريات/مصاريف)</span>
        </div>

        <div class="p-3 rounded-xl bg-white border border-slate-200 shadow-2xs">
            <span class="text-[11px] font-bold text-ocean-700 block">{{ __('safi.cheques_out_period') }}</span>
            <span class="text-base font-black text-slate-900 mt-1 block">{!! format_money($report->treasuryChequesOut) !!}</span>
            <span class="text-[10px] text-slate-400">شيكات صدرت لموردين</span>
        </div>
    </div>
</div>

<!-- Detailed Tables for Each Section (Purchases, Sales, Expenses, Other Incomes) -->
<div class="space-y-6">
    <!-- 1. Purchases Table -->
    @if($showPurchases)
    <div class="report-table-section bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-6">
        <div class="p-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-xs font-bold text-slate-800">
                {{ __('safi.purchases') }} ({{ count($report->purchasesDetails) }})
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-start border-collapse table-fixed" style="font-size: 11px;">
                <colgroup>
                    <col style="width: 3%;">
                    <col style="width: 17%;">
                    <col style="width: 14%;">
                    <col style="width: 11%;">
                    <col style="width: 11%;">
                    <col style="width: 9%;">
                    <col style="width: 8%;">
                    <col style="width: 9%;">
                    <col style="width: 10%;">
                    <col style="width: 8%;">
                </colgroup>
                <thead class="bg-slate-50 text-slate-500 font-bold border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 px-2 text-start">#</th>
                        <th class="py-2.5 px-2 text-start">{{ __('safi.purchase_item') }}</th>
                        <th class="py-2.5 px-2 text-start">{{ __('safi.supplier') }}</th>
                        <th class="py-2.5 px-2 text-start whitespace-nowrap">{{ __('safi.customer') }}</th>
                        <th class="py-2.5 px-2 text-start whitespace-nowrap">{{ __('safi.purchase_price') }}</th>
                        <th class="py-2.5 px-2 text-start whitespace-nowrap">{{ __('safi.sale_price') }}</th>
                        <th class="py-2.5 px-2 text-start whitespace-nowrap">{{ __('safi.representative') }}</th>
                        <th class="py-2.5 px-2 text-center whitespace-nowrap">{{ __('safi.stock_status') }}</th>
                        <th class="py-2.5 px-2 text-start">{{ __('safi.notes') }}</th>
                        <th class="py-2.5 px-2 text-start whitespace-nowrap report-date-col">{{ __('safi.date') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($report->purchasesDetails as $index => $row)
                        <tr class="hover:bg-slate-50/50">
                            <td class="py-2 px-2 text-slate-400">{{ $index + 1 }}</td>
                            <td class="py-2 px-2">
                                <div class="flex items-center gap-1 flex-wrap">
                                    <span class="font-bold text-slate-900 leading-snug">{{ $row['item'] }}</span>
                                    @if(($row['quantity'] ?? 1) > 1)
                                        <span class="px-1.5 py-0.2 rounded bg-ocean-50 border border-ocean-200 text-ocean-700 text-[9.5px] font-black">
                                            ×{{ $row['quantity'] }}
                                        </span>
                                    @endif
                                </div>
                                @if(!empty($row['invoice_no']))
                                    <span class="inline-flex items-center px-1.5 py-0.2 rounded bg-slate-100 border border-slate-200 text-[9px] font-bold text-slate-600 mt-0.5">
                                        {{ app()->getLocale() === 'ar' ? 'فاتورة' : 'Inv' }} {{ $row['invoice_no'] }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-2 px-2 text-slate-600 font-semibold leading-snug">
                                {{ $row['from'] }}
                            </td>
                            <td class="py-2 px-2 text-slate-700 font-semibold whitespace-nowrap truncate" title="{{ $row['to'] ?? '-' }}">
                                {{ $row['to'] ?? '-' }}
                            </td>
                            <td class="py-2 px-2 font-bold text-slate-900 whitespace-nowrap">
                                <div>{!! format_money($row['price']) !!}</div>
                                @if(($row['quantity'] ?? 1) > 1 && !empty($row['unit_price']))
                                    <div class="text-[9.5px] text-slate-400 font-normal">({{ format_money($row['unit_price']) }})</div>
                                @endif
                            </td>
                            <td class="py-2 px-2 font-bold text-slate-900 whitespace-nowrap">
                                {{ $row['sell_price'] !== null ? format_money($row['sell_price']) : '-' }}
                            </td>
                            <td class="py-2 px-2 font-semibold text-slate-800 whitespace-nowrap">
                                {{ !empty($row['representative']) ? $row['representative'] : '-' }}
                            </td>
                            <td class="py-2 px-2 text-center whitespace-nowrap">
                                @if(($row['in_stock_count'] ?? ($row['is_in_stock'] ? 1 : 0)) > 0)
                                    <span class="inline-flex items-center font-bold text-[#66001F]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#66001F] {{ app()->getLocale() === 'ar' ? 'ml-1' : 'mr-1' }}"></span>
                                        @if(($row['quantity'] ?? 1) > 1)
                                            {{ $row['in_stock_count'] }}/{{ $row['quantity'] }} {{ __('safi.in_stock') }}
                                        @else
                                            {{ __('safi.in_stock') }}
                                        @endif
                                    </span>
                                @else
                                    <span class="inline-flex items-center font-bold text-slate-500">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400 {{ app()->getLocale() === 'ar' ? 'ml-1' : 'mr-1' }}"></span>
                                        {{ __('safi.sold') }}
                                    </span>
                                @endif
                            </td>
                            <!-- Dedicated Multi-line Notes Column with Graceful Wrapping -->
                            <td class="py-2 px-2 text-slate-600">
                                @php
                                    $pNote = !empty($row['notes']) ? $row['notes'] : (!empty($row['invoice_notes']) ? $row['invoice_notes'] : '');
                                    if (str_contains($pNote, '| ملاحظة الفاتورة: ')) {
                                        $parts = explode('| ملاحظة الفاتورة: ', $pNote);
                                        $pNote = trim(end($parts));
                                    }
                                @endphp
                                @if(!empty($pNote))
                                    <span class="text-slate-700 font-medium leading-relaxed block break-words" style="word-break: break-word; white-space: normal;" title="{{ $pNote }}">{{ $pNote }}</span>
                                @else
                                    <span class="text-slate-300 font-normal">—</span>
                                @endif
                            </td>
                            <td class="py-2 px-2 text-start whitespace-nowrap report-date-col">
                                <span class="font-bold text-slate-800 block leading-tight whitespace-nowrap">{{ $row['date'] }}</span>
                                @if(!empty($row['time']))
                                    <span class="text-[9.5px] text-slate-400 font-semibold block leading-tight mt-0.5 whitespace-nowrap">{{ $row['time'] }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-4 py-6 text-center text-slate-400">{{ __('safi.no_records') }}</td>
                        </tr>
                    @endforelse
                </tbody>
                @if(count($report->purchasesDetails) > 0)
                    <tfoot class="bg-slate-50 font-bold border-t border-slate-200 text-slate-900">
                        <tr>
                            <td colspan="4" class="px-4 py-3 text-start uppercase">{{ __('safi.total') }}</td>
                            <td class="px-4 py-3 text-slate-900">
                                {!! format_money($report->totalPurchasesPaid) !!}
                            </td>
                            <td class="px-4 py-3 text-slate-900">
                                @php
                                    $purchasesSellSum = array_sum(array_filter(array_column($report->purchasesDetails, 'sell_price'), fn($v) => $v !== null));
                                @endphp
                                {{ $purchasesSellSum > 0 ? format_money($purchasesSellSum) : '-' }}
                            </td>
                            <td></td>
                            <td colspan="3"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
    @endif

    <!-- 2. Sales Table -->
    @if($showSales)
    <div class="report-table-section bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-6">
        <div class="p-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-xs font-bold text-slate-800">
                {{ __('safi.sales') }} ({{ count($report->salesDetails) }})
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-start border-collapse table-fixed" style="font-size: 11px;">
                <colgroup>
                    <col style="width: 3%;">
                    <col style="width: 20%;">
                    <col style="width: 17%;">
                    <col style="width: 12%;">
                    <col style="width: 11%;">
                    <col style="width: 9%;">
                    <col style="width: 8%;">
                    <col style="width: 12%;">
                    <col style="width: 8%;">
                </colgroup>
                <thead class="bg-slate-50 text-slate-500 font-bold border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 px-2 text-start">#</th>
                        <th class="py-2.5 px-2 text-start">{{ __('safi.purchase_item') }}</th>
                        <th class="py-2.5 px-2 text-start">{{ __('safi.supplier') }}</th>
                        <th class="py-2.5 px-2 text-start whitespace-nowrap">{{ __('safi.customer') }}</th>
                        <th class="py-2.5 px-2 text-start whitespace-nowrap">{{ __('safi.purchase_price') }}</th>
                        <th class="py-2.5 px-2 text-start whitespace-nowrap">{{ __('safi.sale_price') }}</th>
                        <th class="py-2.5 px-2 text-start whitespace-nowrap">{{ __('safi.piece_profit') }}</th>
                        <th class="py-2.5 px-2 text-start">{{ __('safi.notes') }}</th>
                        <th class="py-2.5 px-2 text-start whitespace-nowrap report-date-col">{{ __('safi.date') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($report->salesDetails as $index => $row)
                        <tr class="hover:bg-slate-50/50">
                            <td class="py-2 px-2 text-slate-400">{{ $index + 1 }}</td>
                            <td class="py-2 px-2">
                                <span class="font-bold text-slate-900 block leading-snug">{{ $row['item'] }}</span>
                                @if(!empty($row['invoice_no']))
                                    <span class="inline-flex items-center px-1.5 py-0.2 rounded bg-slate-100 border border-slate-200 text-[9px] font-bold text-slate-600 mt-0.5">
                                        {{ app()->getLocale() === 'ar' ? 'فاتورة' : 'Inv' }} {{ $row['invoice_no'] }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-2 px-2 text-slate-600">
                                <div class="font-semibold text-slate-800 leading-snug">{{ $row['from'] }}</div>
                                @if(!empty($row['representative']))
                                    <div class="text-[9.5px] text-slate-400 mt-0.5">
                                        <span>{{ app()->getLocale() === 'ar' ? 'مندوب:' : 'Rep:' }}</span>
                                        <span class="text-slate-600 font-semibold">{{ $row['representative'] }}</span>
                                    </div>
                                @endif
                            </td>
                            <td class="py-2 px-2 text-slate-800 leading-snug">
                                <div class="font-bold text-slate-900">{{ $row['to'] }}</div>
                                @if(!empty($row['customer_phone']))
                                    <div class="text-[9.5px] text-slate-500 font-medium tabular-nums">{{ $row['customer_phone'] }}</div>
                                @endif
                                @if(!empty($row['payment_method']))
                                    <div class="text-[9px] text-slate-400 font-semibold mt-0.5">
                                        @if($row['payment_method'] === 'cash') نقداً
                                        @elseif($row['payment_method'] === 'cliq') CliQ
                                        @elseif($row['payment_method'] === 'cheque') شيك
                                        @else ذمم / آجل
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="py-2 px-2 text-slate-500 whitespace-nowrap">{!! format_money($row['buy_price']) !!}</td>
                            <td class="py-2 px-2 font-bold text-slate-900 whitespace-nowrap">{!! format_money($row['sell_price']) !!}</td>
                            <td class="py-2 px-2 font-bold whitespace-nowrap {{ $row['profit'] >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                {!! format_money($row['profit']) !!}
                            </td>
                            <!-- Dedicated Multi-line Notes Column with Graceful Wrapping -->
                            <td class="py-2 px-2 text-slate-600">
                                @php
                                    $sNote = !empty($row['notes']) ? $row['notes'] : (!empty($row['invoice_notes']) ? $row['invoice_notes'] : '');
                                @endphp
                                @if(!empty($sNote))
                                    <span class="text-slate-700 font-medium leading-relaxed block break-words" style="word-break: break-word; white-space: normal;" title="{{ $sNote }}">{{ $sNote }}</span>
                                @else
                                    <span class="text-slate-300 font-normal">—</span>
                                @endif
                            </td>
                            <td class="py-2 px-2 text-start whitespace-nowrap report-date-col">
                                <span class="font-bold text-slate-800 block leading-tight whitespace-nowrap">{{ $row['sale_date'] }}</span>
                                @if(!empty($row['sale_time']))
                                    <span class="text-[9.5px] text-slate-400 font-semibold block leading-tight mt-0.5 whitespace-nowrap">{{ $row['sale_time'] }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-3 py-6 text-center text-slate-400">{{ __('safi.no_records') }}</td>
                        </tr>
                    @endforelse
                </tbody>
                @if(count($report->salesDetails) > 0)
                    <tfoot class="bg-slate-50 font-bold border-t border-slate-200 text-slate-900">
                        <tr>
                            <td colspan="4" class="px-3 py-3 text-start uppercase">{{ __('safi.total') }}</td>
                            <td class="px-3 py-3  text-slate-700">
                                {!! format_money(array_sum(array_column($report->salesDetails, 'buy_price'))) !!}
                            </td>
                            <td class="px-3 py-3  text-slate-900">
                                {!! format_money(array_sum(array_column($report->salesDetails, 'sell_price'))) !!}
                            </td>
                            <td class="px-3 py-3  text-slate-900">
                                {!! format_money($report->grossProfit) !!}
                            </td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
    @endif

    <!-- 3. Expenses Table -->
    @if($showExpenses)
    <div class="report-table-section bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800">
                {{ __('safi.expenses') }} ({{ count($report->expensesDetails) }})
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-start">
                <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="px-3 py-3 text-start">#</th>
                        <th class="px-3 py-3 text-start">{{ __('safi.expense_title') }}</th>
                        <th class="px-3 py-3 text-start">{{ __('safi.notes') }}</th>
                        <th class="px-3 py-3 text-start">{{ __('safi.amount') }}</th>
                        <th class="px-3 py-3 text-start report-date-col">{{ __('safi.date') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($report->expensesDetails as $index => $row)
                        <tr class="hover:bg-slate-50/50">
                            <td class="px-3 py-3 text-slate-400">{{ $index + 1 }}</td>
                            <td class="px-3 py-3 font-bold text-slate-900">{{ $row['title'] }}</td>
                            <td class="px-3 py-3 text-slate-500">{{ $row['notes'] ?: '-' }}</td>
                            <td class="px-3 py-3  font-bold text-rose-600">{!! format_money($row['amount']) !!}</td>
                            <td class="px-3 py-3 text-start report-date-col">
                                <span class="font-bold text-slate-800 block text-xs leading-tight">{{ $row['date'] }}</span>
                                @if(!empty($row['time']))
                                    <span class="text-[10px] text-slate-400 font-semibold block leading-tight mt-0.5">{{ $row['time'] }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-6 text-center text-slate-400">{{ __('safi.no_records') }}</td>
                        </tr>
                    @endforelse
                </tbody>
                @if(count($report->expensesDetails) > 0)
                    <tfoot class="bg-slate-50 font-bold border-t border-slate-200 text-slate-900">
                        <tr>
                            <td colspan="3" class="px-3 py-3 text-start uppercase">{{ __('safi.total') }}</td>
                            <td class="px-3 py-3  text-rose-600">
                                {!! format_money($report->totalExpenses) !!}
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
    @endif

    <!-- 4. Other Incomes Table -->
    @if($showIncomes)
    <div class="report-table-section bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800">
                {{ __('safi.other_incomes') }} ({{ count($report->incomesDetails) }})
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-start">
                <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="px-3 py-3 text-start">#</th>
                        <th class="px-3 py-3 text-start">{{ __('safi.income_title') }}</th>
                        <th class="px-3 py-3 text-start">{{ __('safi.notes') }}</th>
                        <th class="px-3 py-3 text-start">{{ __('safi.amount') }}</th>
                        <th class="px-3 py-3 text-start report-date-col">{{ __('safi.date') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($report->incomesDetails as $index => $row)
                        <tr class="hover:bg-slate-50/50">
                            <td class="px-3 py-3 text-slate-400">{{ $index + 1 }}</td>
                            <td class="px-3 py-3 font-bold text-slate-900">{{ $row['title'] }}</td>
                            <td class="px-3 py-3 text-slate-500">{{ $row['notes'] ?: '-' }}</td>
                            <td class="px-3 py-3  font-bold text-emerald-700">{!! format_money($row['amount']) !!}</td>
                            <td class="px-3 py-3 text-start report-date-col">
                                <span class="font-bold text-slate-800 block text-xs leading-tight">{{ $row['date'] }}</span>
                                @if(!empty($row['time']))
                                    <span class="text-[10px] text-slate-400 font-semibold block leading-tight mt-0.5">{{ $row['time'] }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-6 text-center text-slate-400">{{ __('safi.no_records') }}</td>
                        </tr>
                    @endforelse
                </tbody>
                @if(count($report->incomesDetails) > 0)
                    <tfoot class="bg-slate-50 font-bold border-t border-slate-200 text-slate-900">
                        <tr>
                            <td colspan="3" class="px-3 py-3 text-start uppercase">{{ __('safi.total') }}</td>
                            <td class="px-3 py-3  text-emerald-700">
                                {!! format_money($report->otherIncome) !!}
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
    @endif

    <!-- 5. Employee Payroll & Financial Movements Table (Clean, Professional, All Details) -->
    @if($showEmployees || !empty($report->employeesDetails))
    <div class="report-table-section bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800">
                شؤون ورواتب الموظفين ({{ count($report->employeesDetails) }})
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-start">
                <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="px-3 py-3 text-start">#</th>
                        <th class="px-3 py-3 text-start">اسم الموظف</th>
                        <th class="px-3 py-3 text-start">المسمى الوظيفي</th>
                        <th class="px-3 py-3 text-start">الهاتف</th>
                        <th class="px-3 py-3 text-start">نوع العملية</th>
                        <th class="px-3 py-3 text-start">طريقة الدفع</th>
                        <th class="px-3 py-3 text-start">المبلغ</th>
                        <th class="px-3 py-3 text-start">ملاحظات</th>
                        <th class="px-3 py-3 text-start report-date-col">التاريخ والوقت</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($report->employeesDetails as $index => $row)
                        <tr class="hover:bg-slate-50/50">
                            <td class="px-3 py-3 text-slate-400">{{ $index + 1 }}</td>
                            <td class="px-3 py-3 font-bold text-slate-900">{{ $row['employee_name'] }}</td>
                            <td class="px-3 py-3 text-slate-600">{{ $row['job_title'] ?: '-' }}</td>
                            <td class="px-3 py-3 text-slate-600 font-mono">{{ $row['phone'] ?: '-' }}</td>
                            <td class="px-3 py-3 font-semibold {{ in_array($row['type'], ['salary', 'advance', 'bonus']) ? 'text-rose-700' : 'text-slate-700' }}">
                                {{ $row['type_label'] }}
                            </td>
                            <td class="px-3 py-3 text-slate-600">{{ $row['payment_method'] }}</td>
                            <td class="px-3 py-3 font-bold {{ in_array($row['type'], ['salary', 'advance', 'bonus']) ? 'text-rose-600' : 'text-slate-800' }}">
                                {!! format_money($row['amount']) !!}
                            </td>
                            <td class="px-3 py-3 text-slate-500">{{ $row['notes'] ?: '-' }}</td>
                            <td class="px-3 py-3 text-start report-date-col">
                                <span class="font-bold text-slate-800 block text-xs leading-tight">{{ $row['date'] }}</span>
                                @if(!empty($row['time']))
                                    <span class="text-[10px] text-slate-400 font-semibold block leading-tight mt-0.5">{{ $row['time'] }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-3 py-6 text-center text-slate-400">{{ __('safi.no_records') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>
