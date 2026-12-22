<x-app-layout>
    <x-slot name="header">
        {{ __('safi.reports_daily') }}
    </x-slot>

    <!-- Top Picker & Actions bar -->
    <div class="mb-6 p-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm flex flex-col gap-4 no-print w-full">
        <form method="GET" action="{{ route('reports.daily') }}" id="reportFilterForm" class="flex flex-col md:flex-row md:items-center justify-between gap-4 w-full">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2">
                    <label class="text-xs font-bold text-slate-700 whitespace-nowrap">{{ __('safi.select_date') }}:</label>
                    <input type="date" name="date" value="{{ $dateInput }}" onchange="this.form.submit()" class="text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F] shadow-sm" />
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
    <div id="reportPdfArea" class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-sm">
        <!-- Professional Report Header -->
        <div class="mb-6 pb-6 border-b-2 border-slate-200 flex flex-col md:flex-row items-center justify-between gap-4">
            <div class="text-start">
                <h1 class="text-xl font-black text-slate-900 leading-tight">
                    {{ __('safi.reports_daily') }}
                </h1>
            </div>

            <!-- Centered Date Headline -->
            <div class="text-center">
                <span class="inline-block text-sm font-black text-[#66001F] bg-ocean-50 border border-ocean-200 px-4 py-1.5 rounded-full shadow-sm">
                    {{ $dateInput }}
                </span>
            </div>

            <div class="text-end">
                <span class="block text-[10px] text-slate-400">
                    {{ app()->getLocale() === 'ar' ? 'تاريخ التوليد: ' : 'Generated: ' }}{{ date('Y-m-d H:i') }}
                </span>
            </div>
        </div>

        @include('reports.partials.metrics', ['report' => $report, 'sections' => $sections])
    </div>

    <!-- Executive PDF Download Script (100% Native Arabic Typography via html-to-image) -->
    <script>
        async function downloadExecutivePdf() {
            const btn = document.getElementById('btnDownloadPdf');
            const btnText = document.getElementById('btnDownloadPdfText');
            const originalText = btnText ? btnText.innerText : '';
            const filename = 'report_daily_{{ $dateInput }}.pdf';

            try {
                if (btn) btn.disabled = true;
                if (btnText) btnText.innerText = '{{ app()->getLocale() === "ar" ? "جاري تجهيز وتحميل الـ PDF..." : "Preparing PDF..." }}';

                const exportUrl = "{{ route('reports.export.pdf', array_merge(request()->query(), ['type' => 'daily', 'date' => $dateInput, 'preview' => 1])) }}";
                const response = await fetch(exportUrl, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const htmlText = await response.text();

                const iframe = document.createElement('iframe');
                iframe.style.position = 'fixed';
                iframe.style.top = '0';
                iframe.style.left = '-10000px';
                iframe.style.width = '1120px';
                iframe.style.height = '1400px';
                iframe.style.border = 'none';
                iframe.style.visibility = 'hidden';
                document.body.appendChild(iframe);

                const iframeDoc = iframe.contentWindow.document;
                iframeDoc.open();
                iframeDoc.write(htmlText);
                iframeDoc.close();

                if (iframe.contentWindow.document.fonts && iframe.contentWindow.document.fonts.ready) {
                    await iframe.contentWindow.document.fonts.ready;
                }
                await new Promise(resolve => setTimeout(resolve, 300));

                const targetEl = iframeDoc.querySelector('.report-wrapper') || iframeDoc.body;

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

                    const marginX = 8;
                    const marginY = 8;
                    const availableWidth = pdfWidth - (marginX * 2);
                    const availableHeight = pdfHeight - (marginY * 2);

                    const contentWidth = availableWidth;
                    const contentHeight = (img.height * contentWidth) / img.width;

                    // If it fits into 1 page or slightly exceeds, fit on 1 single page nicely
                    if (contentHeight <= (availableHeight * 1.15)) {
                        const finalHeight = Math.min(contentHeight, availableHeight);
                        pdf.addImage(dataUrl, 'PNG', marginX, marginY, contentWidth, finalHeight, '', 'FAST');
                    } else {
                        // Multi-page clean canvas slicing using offscreen canvas to avoid tearing tables
                        const totalPages = Math.ceil(contentHeight / availableHeight);
                        const canvas = document.createElement('canvas');
                        const ctx = canvas.getContext('2d');
                        const pagePxHeight = (availableHeight / contentHeight) * img.height;

                        for (let i = 0; i < totalPages; i++) {
                            if (i > 0) pdf.addPage('a4', 'l');
                            
                            canvas.width = img.width;
                            canvas.height = Math.min(pagePxHeight, img.height - (i * pagePxHeight));

                            ctx.fillStyle = '#ffffff';
                            ctx.fillRect(0, 0, canvas.width, canvas.height);
                            ctx.drawImage(
                                img,
                                0, i * pagePxHeight, img.width, canvas.height,
                                0, 0, canvas.width, canvas.height
                            );

                            const pageData = canvas.toDataURL('image/png', 0.98);
                            const sliceHeightMm = (canvas.height * contentWidth) / img.width;
                            pdf.addImage(pageData, 'PNG', marginX, marginY, contentWidth, sliceHeightMm, '', 'FAST');
                        }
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

                document.body.removeChild(iframe);
            } catch (err) {
                console.error('PDF download error:', err);
                const fallbackUrl = "{{ route('reports.export.pdf', array_merge(request()->query(), ['type' => 'daily', 'date' => $dateInput, 'download' => 1])) }}";
                window.location.href = fallbackUrl;
            } finally {
                if (btn) btn.disabled = false;
                if (btnText) btnText.innerText = originalText;
            }
        }
    </script>
</x-app-layout>
