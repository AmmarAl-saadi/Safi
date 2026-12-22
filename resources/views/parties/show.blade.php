<x-app-layout>
    <x-slot name="header">
        {{ $party->name }}
    </x-slot>

    <!-- Party Header Card -->
    <div class="mb-6 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-black text-xl">
                    {{ mb_substr($party->name, 0, 1) }}
                </div>
                <div>
                    <h2 class="text-xl font-bold text-slate-900">{{ $party->name }}</h2>
                    <p class="text-xs text-slate-500 ">{{ $party->phone ?? __('safi.no_records') }}</p>
                </div>
            </div>
            @if($party->notes)
                <p class="mt-3 text-xs text-slate-600 bg-slate-50 p-3 rounded-xl border border-slate-200 max-w-xl">{{ $party->notes }}</p>
            @endif
        </div>

        <div class="flex items-center gap-4">
            <div class="text-center px-4 py-2 bg-slate-50 rounded-xl border border-slate-200">
                <span class="text-[11px] font-semibold text-slate-500 block">{{ __('safi.total_purchases') }}</span>
                <span class="text-base font-bold text-slate-900">{{ format_money($totalPurchases) }}</span>
            </div>
            <div class="text-center px-4 py-2 bg-slate-50 rounded-xl border border-slate-200">
                <span class="text-[11px] font-semibold text-slate-500 block">{{ __('safi.total_sales') }}</span>
                <span class="text-base font-bold text-emerald-700">{{ format_money($totalSales) }}</span>
            </div>
            <a href="{{ route('parties.edit', $party) }}" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50">
                {{ __('safi.edit') }}
            </a>
        </div>
    </div>

    <!-- Purchases and Sales Grids -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Bought From Party (Supplier) -->
        @php
            $purchaseRows = $party->purchases
                ->groupBy(fn ($piece) => $piece->purchase_invoice_id ? 'i' . $piece->purchase_invoice_id : 'p' . $piece->id)
                ->map(fn ($pieces) => [
                    'id' => $pieces->min('id'),
                    'invoice' => $pieces->first()->invoice,
                    'lines' => \App\Models\PurchaseInvoice::groupIntoLines($pieces),
                    'total' => round($pieces->sum(fn ($piece) => (float) $piece->price), 3),
                    'piece_count' => $pieces->count(),
                    'status' => $pieces->first()->status,
                    'date' => $pieces->first()->date,
                    'time' => $pieces->first()->created_at,
                ])
                ->sortByDesc(fn ($row) => [$row['date']->getTimestamp(), $row['id']])
                ->values();
        @endphp
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden flex flex-col">
            <div class="p-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span>
                    {{ __('safi.bought_from_party') }} ({{ $purchaseRows->count() }})
                </h3>
            </div>
            <div class="flex-1 overflow-x-auto">
                <table class="w-full text-xs text-start">
                    <thead class="bg-slate-50/50 text-slate-500 font-semibold border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-2.5 text-start">{{ __('safi.purchase_item') }}</th>
                            <th class="px-4 py-2.5 text-start">{{ __('safi.purchase_price') }}</th>
                            <th class="px-4 py-2.5 text-start">{{ __('safi.status') }}</th>
                            <th class="px-4 py-2.5 text-end">{{ __('safi.date') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($purchaseRows as $row)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-4 py-3">
                                    @if($row['invoice'])
                                        <span class="inline-block px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-[10px] font-black text-slate-600 mb-1">
                                            {{ __('safi.invoice') }} {{ $row['invoice']->invoice_no }}
                                        </span>
                                    @endif
                                    @foreach($row['lines'] as $line)
                                        <span class="flex items-center gap-1.5 flex-wrap leading-tight">
                                            <span class="font-bold text-slate-900">{{ $line['item'] }}</span>
                                            <span class="px-1.5 py-0.5 rounded bg-ocean-50 border border-ocean-200 text-ocean-700 text-[10px] font-black">×{{ $line['quantity'] }}</span>
                                        </span>
                                    @endforeach
                                </td>
                                <td class="px-4 py-3 font-bold text-slate-900">{{ format_money($row['total']) }}</td>
                                <td class="px-4 py-3"><x-badge :status="$row['status']" /></td>
                                <td class="px-4 py-3 text-end text-slate-500 ">
                                    <span class="font-bold text-slate-800 block text-xs leading-tight">{{ $row['date']->format('Y-m-d') }}</span>
                                    @if($row['time'])
                                        <span class="text-[10px] text-slate-400 font-semibold block leading-tight mt-0.5">{{ $row['time']->format('H:i') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-slate-400">{{ __('safi.no_records') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Sold To Party (Customer) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden flex flex-col">
            <div class="p-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                    {{ __('safi.sold_to_party') }} ({{ $party->sales->count() }})
                </h3>
            </div>
            <div class="flex-1 overflow-x-auto">
                <table class="w-full text-xs text-start">
                    <thead class="bg-slate-50/50 text-slate-500 font-semibold border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-2.5 text-start">{{ __('safi.purchase_item') }}</th>
                            <th class="px-4 py-2.5 text-start">{{ __('safi.sale_price') }}</th>
                            <th class="px-4 py-2.5 text-start">{{ __('safi.piece_profit') }}</th>
                            <th class="px-4 py-2.5 text-end">{{ __('safi.date') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($party->sales as $s)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-4 py-3 font-bold text-slate-900">{{ $s->purchase?->item ?? '-' }}</td>
                                <td class="px-4 py-3 font-semibold text-slate-900">{{ format_money($s->price) }}</td>
                                <td class="px-4 py-3 font-bold {{ $s->profit >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                    {{ format_money($s->profit) }}
                                </td>
                                <td class="px-4 py-3 text-end text-slate-500 ">
                                    <span class="font-bold text-slate-800 block text-xs leading-tight">{{ $s->date->format('Y-m-d') }}</span>
                                    @if($s->created_at)
                                        <span class="text-[10px] text-slate-400 font-semibold block leading-tight mt-0.5">{{ $s->created_at->format('H:i') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-slate-400">{{ __('safi.no_records') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>

