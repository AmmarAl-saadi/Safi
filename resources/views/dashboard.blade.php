<x-app-layout>
    <x-slot name="header">
        {{ __('safi.dashboard') }}
    </x-slot>

    <!-- Welcome & Net Profit Executive Header (Solid Executive Card matching FaceAttend) -->
    <div class="mb-6 p-6 rounded-2xl bg-[#66001F] text-white border border-[#52001A] shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <span class="inline-block px-3 py-1 rounded-md text-xs font-bold bg-white/10 text-white mb-2">
                {{ __('safi.current_month_summary') }} ({{ $monthlyReport->periodTitle }})
            </span>
            <h2 class="text-2xl font-black text-white tracking-tight">
                {{ __('safi.welcome_back') }}، {{ Auth::user()->name }}
            </h2>
            <p class="text-xs text-ocean-100/90 mt-1 max-w-xl font-medium">
                {{ __('safi.tagline') }}
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('treasury.index') }}" class="text-start md:text-end bg-white/10 hover:bg-white/15 p-3.5 px-4 rounded-xl border border-white/10 transition block">
                <span class="text-[11px] text-ocean-200 block font-semibold">{{ __('safi.treasury_balance') }}</span>
                <span class="text-xl font-black tracking-tight text-white whitespace-nowrap block">
                    {{ format_money($treasuryBalance) }}
                </span>
                <span class="text-[10px] text-ocean-200/90 font-medium block mt-0.5">
                    {{ app()->getLocale() === 'ar' ? 'كاش الصندوق الفعلي' : 'Available Cash' }}
                </span>
            </a>

            <div class="text-start md:text-end bg-[#52001A] p-3.5 px-5 rounded-xl border border-white/10 shadow-inner">
                <span class="text-[11px] text-ocean-200 block font-semibold">{{ __('safi.net_profit') }}</span>
                <span class="text-2xl font-black tracking-tight text-white whitespace-nowrap block">
                    {{ format_money($monthlyReport->netProfit) }}
                </span>
                <span class="text-[10px] text-emerald-300 font-bold block mt-0.5">
                    {{ app()->getLocale() === 'ar' ? 'أرباح الشهر الحالي' : 'Current Month Profit' }}
                </span>
            </div>
        </div>
    </div>

    <!-- Monthly KPI Grid -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <x-stat-card 
            :title="__('safi.total_sales')" 
            :value="$monthlyReport->totalSalesReceived" 
            :sub="__('safi.status_done')" />

        <x-stat-card 
            :title="__('safi.gross_profit')" 
            :value="$monthlyReport->grossProfit" 
            :sub="__('safi.status_done')" />

        <x-stat-card 
            :title="__('safi.in_stock_count')" 
            :value="$monthlyReport->inStockCount" 
            :isMoney="false" 
            :sub="__('safi.in_stock_cost') . ': ' . format_money($monthlyReport->inStockTotalCost)" />

        <x-stat-card 
            :title="__('safi.pending_purchases')" 
            :value="$monthlyReport->pendingPurchasesTotal" 
            :sub="__('safi.pending_sales') . ': ' . format_money($monthlyReport->pendingSalesTotal)" />
    </div>

    <!-- Quick Shortcuts & Chart Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <!-- Monthly Chart -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                <h3 class="text-sm font-bold text-slate-800">{{ __('safi.sales_vs_expenses') }}</h3>
                <a href="{{ route('reports.monthly') }}" class="text-xs text-[#66001F] font-bold hover:underline">
                    {{ __('safi.reports_monthly') }}
                </a>
            </div>
            <div class="flex-1 h-60">
                <canvas id="dashboardChart"></canvas>
            </div>
        </div>

        <!-- Quick Actions & Summaries (Clean text without emojis or decorative icons) -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-800 mb-3 pb-2 border-b border-slate-100">{{ __('safi.actions') }}</h3>
                <div class="grid grid-cols-1 gap-2.5">
                    <a href="{{ route('treasury.create') }}" class="flex items-center justify-between p-3 rounded-xl bg-ocean-50 hover:bg-ocean-100 text-[#66001F] border border-ocean-200 transition font-bold text-xs">
                        <span>{{ __('safi.new_treasury_transaction') }}</span>
                        <span class="text-[#66001F] font-normal">→</span>
                    </a>
                    <a href="{{ route('purchases.create') }}" class="flex items-center justify-between p-3 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-800 border border-slate-200 transition font-bold text-xs">
                        <span>{{ __('safi.new_purchase') }}</span>
                        <span class="text-slate-400 font-normal">→</span>
                    </a>
                    <a href="{{ route('sales.create') }}" class="flex items-center justify-between p-3 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-800 border border-slate-200 transition font-bold text-xs">
                        <span>{{ __('safi.new_sale') }}</span>
                        <span class="text-slate-400 font-normal">→</span>
                    </a>
                    <a href="{{ route('expenses.create') }}" class="flex items-center justify-between p-3 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-800 border border-slate-200 transition font-bold text-xs">
                        <span>{{ __('safi.new_expense') }}</span>
                        <span class="text-slate-400 font-normal">→</span>
                    </a>
                    <a href="{{ route('incomes.create') }}" class="flex items-center justify-between p-3 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-800 border border-slate-200 transition font-bold text-xs">
                        <span>{{ __('safi.new_income') }}</span>
                        <span class="text-slate-400 font-normal">→</span>
                    </a>
                </div>
            </div>

            <!-- Formula note -->
            <div class="mt-4 p-3 bg-slate-50 rounded-xl border border-slate-200 text-xs text-slate-600">
                <span class="font-bold text-slate-800 block mb-1">{{ __('safi.net_profit_formula') }}</span>
                <span>{{ __('safi.net_profit_formula_desc') }}</span>
            </div>
        </div>
    </div>

    <!-- Last 10 Transactions Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800">
                {{ __('safi.last_10_transactions') }}
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-start">
                <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3 text-start">{{ __('safi.type') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('safi.details') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('safi.party') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('safi.amount') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('safi.status') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('safi.date') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($recentTransactions as $item)
                        <tr class="hover:bg-slate-50/50">
                            <td class="px-4 py-3">
                                <span class="text-xs font-bold text-slate-700">
                                    {{ match($item['type']) {
                                        'purchase' => __('safi.purchases'),
                                        'sale' => __('safi.sales'),
                                        'expense' => __('safi.expenses'),
                                        'income' => __('safi.incomes'),
                                        default => $item['type']
                                    } }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-bold text-slate-900">
                                <a href="{{ $item['route'] }}" class="hover:underline">
                                    {{ $item['title'] }}
                                </a>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $item['party'] }}</td>
                            <td class="px-4 py-3  font-bold text-slate-900">
                                {{ format_money($item['amount']) }}
                                @if(isset($item['profit']))
                                    <span class="block text-[10px] text-slate-500">
                                        {{ __('safi.piece_profit') }}: {{ format_money($item['profit']) }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <x-badge :status="$item['status']" />
                            </td>
                            <td class="px-4 py-3 text-end  text-slate-500">{{ $item['date']->format('Y-m-d') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-slate-400">{{ __('safi.no_records') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Chart Init -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const ctx = document.getElementById('dashboardChart');
            if (ctx && window.Chart) {
                const chartData = @json($monthlyReport->chartData);

                new window.Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: chartData.labels,
                        datasets: [
                            {
                                label: '{{ __('safi.purchases') }}',
                                data: chartData.purchases,
                                backgroundColor: '#3D0012', // Deep Charcoal / Slate for Purchases
                                borderWidth: 0,
                                borderRadius: 0,
                            },
                            {
                                label: '{{ __('safi.total_sales') }}',
                                data: chartData.sales,
                                backgroundColor: '#2b6cb0', // Classic Corporate Blue for Sales
                                borderWidth: 0,
                                borderRadius: 0,
                            },
                            {
                                label: '{{ __('safi.total_expenses') }}',
                                data: chartData.expenses,
                                backgroundColor: '#718096', // Classic Slate Grey for Expenses
                                borderWidth: 0,
                                borderRadius: 0,
                            },
                            {
                                label: '{{ __('safi.net_profit') }}',
                                data: chartData.netProfit,
                                backgroundColor: '#38a169', // Classic Clean Forest Green for Profit
                                borderWidth: 0,
                                borderRadius: 0,
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        categoryPercentage: 0.65,
                        barPercentage: 0.85,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    usePointStyle: true,
                                    pointStyle: 'rect',
                                    boxWidth: 10,
                                    padding: 18,
                                    font: { family: 'Cairo', size: 11, weight: 'bold' },
                                    color: '#2d3748'
                                }
                            },
                            tooltip: {
                                padding: 10,
                                cornerRadius: 4,
                                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                bodyFont: { family: 'Cairo', size: 11 },
                                titleFont: { family: 'Cairo', weight: 'bold', size: 12 },
                                callbacks: {
                                    label: function(context) {
                                        let label = context.dataset.label || '';
                                        let val = context.parsed.y;
                                        return label + ': ' + val.toLocaleString() + ' د.أ';
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                grid: { display: false },
                                ticks: { 
                                    font: { family: 'Cairo', size: 11, weight: '600' },
                                    color: '#4a5568'
                                }
                            },
                            y: {
                                grid: { 
                                    color: '#E9E0CE',
                                    drawBorder: false
                                },
                                ticks: { 
                                    font: { size: 10 },
                                    color: '#718096',
                                    callback: function(value) {
                                        return value.toLocaleString();
                                    }
                                }
                            }
                        }
                    }
                });
            }
        });
    </script>
</x-app-layout>
