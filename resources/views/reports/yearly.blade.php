<x-app-layout>
    <x-slot name="header">
        {{ __('safi.reports_yearly') }}
    </x-slot>

    <!-- Top Controls bar -->
    <div class="mb-6 p-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm flex flex-col gap-4 no-print w-full">
        <form method="GET" action="{{ route('reports.yearly') }}" class="flex flex-col md:flex-row md:items-center justify-between gap-4 w-full">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2">
                    <label class="text-xs font-bold text-slate-700 whitespace-nowrap">{{ __('safi.select_year') }}:</label>
                    <input type="number" name="year" value="{{ $yearInput }}" min="2000" max="2099" onchange="this.form.submit()" class="text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F] shadow-sm w-28" />
                </div>

                <div class="h-5 w-px bg-slate-200 hidden sm:block"></div>

                <!-- Section Selector Checkboxes -->
                <div class="flex flex-wrap items-center gap-2 text-xs font-bold text-slate-700">
                    <span class="text-slate-400 font-semibold whitespace-nowrap">{{ app()->getLocale() === 'ar' ? 'عرض الأقسام:' : 'Show Sections:' }}</span>
                    
                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-50 cursor-pointer whitespace-nowrap {{ in_array('purchases', $sections) ? 'border-[#66001F] text-[#66001F]' : 'text-slate-500' }}">
                        <input type="checkbox" name="sections[]" value="purchases" {{ in_array('purchases', $sections) ? 'checked' : '' }} onchange="this.form.submit()" class="rounded border-slate-300 text-[#66001F] focus:ring-[#66001F]">
                        <span>{{ __('safi.purchases') }}</span>
                    </label>

                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-50 cursor-pointer whitespace-nowrap {{ in_array('sales', $sections) ? 'border-[#66001F] text-[#66001F]' : 'text-slate-500' }}">
                        <input type="checkbox" name="sections[]" value="sales" {{ in_array('sales', $sections) ? 'checked' : '' }} onchange="this.form.submit()" class="rounded border-slate-300 text-[#66001F] focus:ring-[#66001F]">
                        <span>{{ __('safi.sales') }}</span>
                    </label>

                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-50 cursor-pointer whitespace-nowrap {{ in_array('expenses', $sections) ? 'border-[#66001F] text-[#66001F]' : 'text-slate-500' }}">
                        <input type="checkbox" name="sections[]" value="expenses" {{ in_array('expenses', $sections) ? 'checked' : '' }} onchange="this.form.submit()" class="rounded border-slate-300 text-[#66001F] focus:ring-[#66001F]">
                        <span>{{ __('safi.expenses') }}</span>
                    </label>

                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-50 cursor-pointer whitespace-nowrap {{ in_array('incomes', $sections) ? 'border-[#66001F] text-[#66001F]' : 'text-slate-500' }}">
                        <input type="checkbox" name="sections[]" value="incomes" {{ in_array('incomes', $sections) ? 'checked' : '' }} onchange="this.form.submit()" class="rounded border-slate-300 text-[#66001F] focus:ring-[#66001F]">
                        <span>{{ __('safi.other_incomes') }}</span>
                    </label>
                </div>
            </div>

            <div class="flex items-center gap-2 self-start md:self-auto flex-shrink-0">
                <button type="button" id="btnDownloadPdf" onclick="downloadExecutivePdf()" style="background-color: #66001F !important; color: #ffffff !important;" class="inline-flex items-center gap-1.5 px-4 py-2 hover:bg-[#52001A] text-white text-xs font-bold rounded-xl shadow-sm transition cursor-pointer">
                    <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10"/>
                    </svg>
                    <span id="btnDownloadPdfText">{{ __('safi.download_pdf') }}</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Printable & PDF Report Canvas -->
    <div id="reportPdfArea" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
        <!-- Professional Report Header -->
        <div class="mb-6 pb-6 border-b-2 border-slate-200 flex flex-col md:flex-row items-center justify-between gap-4">
            <div class="text-start">
                <h1 class="text-xl font-black text-slate-900 leading-tight">
                    {{ __('safi.reports_yearly') }}
                </h1>
            </div>

            <!-- Centered Date Headline -->
            <div class="text-center">
                <span class="inline-block text-sm font-black text-[#66001F] bg-ocean-50 border border-ocean-200 px-4 py-1.5 rounded-full shadow-sm">
                    {{ $yearInput }}
                </span>
            </div>

            <div class="text-end">
                <span class="block text-[10px] text-slate-400">
                    {{ app()->getLocale() === 'ar' ? 'تاريخ التوليد: ' : 'Generated: ' }}{{ date('Y-m-d H:i') }}
                </span>
            </div>
        </div>

        <!-- Yearly Month-by-Month Chart -->
        <div class="rounded-2xl border border-slate-200 p-5 shadow-sm mb-6 bg-slate-50/30">
            <h3 class="text-sm font-bold text-slate-800 mb-4">{{ __('safi.monthly_breakdown') }} ({{ __('safi.sales_vs_expenses') }})</h3>
            <div class="h-64">
                <canvas id="yearlyChart"></canvas>
            </div>
        </div>

        <!-- Month-by-Month Table -->
        <div class="rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-6">
            <div class="p-4 bg-slate-50 border-b border-slate-200">
                <h3 class="text-sm font-bold text-slate-800">{{ __('safi.monthly_breakdown') }}</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-start">
                    <thead class="bg-slate-50/60 text-slate-500 font-semibold border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3 text-start">{{ __('safi.date') }}</th>
                            <th class="px-4 py-3 text-start">{{ __('safi.total_sales') }}</th>
                            <th class="px-4 py-3 text-start">{{ __('safi.gross_profit') }}</th>
                            <th class="px-4 py-3 text-start">{{ __('safi.total_expenses') }}</th>
                            <th class="px-4 py-3 text-start">{{ __('safi.other_incomes') }}</th>
                            <th class="px-4 py-3 text-end">{{ __('safi.net_profit') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                        @foreach($report->periodBreakdown as $m)
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-4 py-3 font-bold text-slate-900">{{ $m['label'] }}</td>
                                <td class="px-4 py-3  text-slate-900">{{ format_money($m['sales']) }}</td>
                                <td class="px-4 py-3  {{ $m['gross_profit'] >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">{{ format_money($m['gross_profit']) }}</td>
                                <td class="px-4 py-3  text-rose-600">{{ format_money($m['expenses']) }}</td>
                                <td class="px-4 py-3  text-emerald-700">{{ format_money($m['other_income']) }}</td>
                                <td class="px-4 py-3 text-end font-bold  {{ $m['net_profit'] >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                    {{ format_money($m['net_profit']) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @include('reports.partials.metrics', ['report' => $report, 'sections' => $sections])
    </div>

    <!-- Chart Script & PDF Download Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const ctx = document.getElementById('yearlyChart');
            if (ctx && window.Chart) {
                const chartData = @json($report->chartData);
                new window.Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: chartData.labels,
                        datasets: [
                            {
                                label: '{{ __('safi.purchases') }}',
                                data: chartData.purchases,
                                backgroundColor: '#3D0012', // Deep Charcoal for Purchases
                                borderWidth: 0,
                                borderRadius: 0,
                            },
                            {
                                label: '{{ __('safi.total_sales') }}',
                                data: chartData.sales,
                                backgroundColor: '#2b6cb0',
                                borderWidth: 0,
                                borderRadius: 0,
                            },
                            {
                                label: '{{ __('safi.total_expenses') }}',
                                data: chartData.expenses,
                                backgroundColor: '#718096',
                                borderWidth: 0,
                                borderRadius: 0,
                            },
                            {
                                label: '{{ __('safi.net_profit') }}',
                                data: chartData.netProfit,
                                backgroundColor: '#38a169',
                                borderWidth: 0,
                                borderRadius: 0,
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        categoryPercentage: 0.7,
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

        async function downloadExecutivePdf() {
            const btn = document.getElementById('btnDownloadPdf');
            const btnText = document.getElementById('btnDownloadPdfText');
            const originalText = btnText ? btnText.innerText : '';
            const filename = 'report_yearly_{{ $yearInput }}.pdf';

            try {
                if (btn) btn.disabled = true;
                if (btnText) btnText.innerText = '{{ app()->getLocale() === "ar" ? "جاري تجهيز وتحميل الـ PDF..." : "Preparing PDF..." }}';

                const exportUrl = "{{ route('reports.export.pdf', array_merge(request()->query(), ['type' => 'yearly', 'year' => $yearInput, 'preview' => 1])) }}";
                const response = await fetch(exportUrl, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const htmlText = await response.text();

                const parser = new DOMParser();
                const doc = parser.parseFromString(htmlText, 'text/html');
                const reportWrapper = doc.querySelector('.report-wrapper');

                if (!reportWrapper) {
                    throw new Error('Could not find report markup');
                }

                const styles = Array.from(doc.querySelectorAll('style, link[rel="stylesheet"]'))
                    .map(el => el.outerHTML)
                    .join('\n');

                const offscreenContainer = document.createElement('div');
                offscreenContainer.id = 'offscreenPdfContainer';
                offscreenContainer.style.position = 'fixed';
                offscreenContainer.style.left = '-9999px';
                offscreenContainer.style.top = '0';
                offscreenContainer.style.width = '1120px';
                offscreenContainer.style.background = '#ffffff';
                offscreenContainer.style.zIndex = '-9999';
                offscreenContainer.innerHTML = styles + reportWrapper.outerHTML;
                document.body.appendChild(offscreenContainer);

                if (document.fonts && document.fonts.ready) {
                    await document.fonts.ready;
                }

                const targetEl = offscreenContainer.querySelector('.report-wrapper');

                if (window.htmlToImage && window.jspdf) {
                    const dataUrl = await window.htmlToImage.toPng(targetEl, {
                        quality: 0.98,
                        pixelRatio: 2,
                        backgroundColor: '#ffffff'
                    });

                    const { jsPDF } = window.jspdf;
                    const pdf = new jsPDF('l', 'mm', 'a4');
                    const pdfWidth = pdf.internal.pageSize.getWidth();
                    const pdfHeight = pdf.internal.pageSize.getHeight();

                    const img = new Image();
                    img.src = dataUrl;
                    await new Promise(r => img.onload = r);

                    const contentWidth = pdfWidth - 16;
                    const contentHeight = (img.height * contentWidth) / img.width;

                    let heightLeft = contentHeight;
                    let position = 8;
                    const pageCanvasHeight = (pdfHeight - 16);

                    pdf.addImage(dataUrl, 'PNG', 8, position, contentWidth, contentHeight, '', 'FAST');
                    heightLeft -= pageCanvasHeight;

                    while (heightLeft > 0) {
                        position = position - pageCanvasHeight;
                        pdf.addPage('a4', 'l');
                        pdf.addImage(dataUrl, 'PNG', 8, position, contentWidth, contentHeight, '', 'FAST');
                        heightLeft -= pageCanvasHeight;
                    }

                    pdf.save(filename);
                } else {
                    const opt = {
                        margin:       [6, 8, 8, 8],
                        filename:     filename,
                        image:        { type: 'jpeg', quality: 0.98 },
                        html2canvas:  { 
                            scale: 2, 
                            useCORS: true, 
                            logging: false
                        },
                        jsPDF:        { unit: 'mm', format: 'a4', orientation: 'landscape' },
                        pagebreak:    { 
                            mode: ['avoid-all', 'css', 'legacy'],
                            avoid: ['.kpi-table', '.audit-strip', '.section-header', 'tr', 'td']
                        }
                    };
                    await window.html2pdf().set(opt).from(targetEl).save();
                }

                document.body.removeChild(offscreenContainer);
            } catch (err) {
                console.error('PDF download error:', err);
                const fallbackUrl = "{{ route('reports.export.pdf', array_merge(request()->query(), ['type' => 'yearly', 'year' => $yearInput, 'download' => 1])) }}";
                window.location.href = fallbackUrl;
            } finally {
                if (btn) btn.disabled = false;
                if (btnText) btnText.innerText = originalText;
            }
        }
    </script>
</x-app-layout>
