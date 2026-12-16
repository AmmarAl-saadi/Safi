<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $report->periodTitle }} - {{ __('safi.app_name') }}</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/img/favicon.png?v=3.0">
    <link rel="shortcut icon" href="/favicon.ico?v=3.0">
    <!-- html2pdf for direct client-side PDF download -->
    <script src="/js/html-to-image.min.js"></script>
    <script src="/js/jspdf.umd.min.js"></script>
    <script src="/js/html2pdf.bundle.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <style>
        /* ==========================================================================
           RESET & DOCUMENT SETUP (Print & DomPDF Strict Compatibility)
           ========================================================================== */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        @page {
            size: A4 landscape;
            margin: 6mm 8mm 6mm 8mm;
            @bottom-right {
                content: counter(page);
            }
        }

        html, body {
            font-family: 'Cairo', 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif !important;
            background: #ffffff;
            color: #0f172a;
            font-size: 10px;
            line-height: 1.35;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            direction: {{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }};
        }

        .report-wrapper {
            width: 100%;
            max-width: 100%;
            padding: 2px 4px 10px 4px;
            margin: 0 auto;
        }

        /* Monospace / Tabular figures for pure accounting clarity */
        .tabular-nums {
            font-variant-numeric: tabular-nums;
            font-feature-settings: "tnum";
            letter-spacing: -0.01em;
        }

        /* ==========================================================================
           HEADER / FORMAL LETTERHEAD
           ========================================================================== */
        .doc-header {
            width: 100%;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }

        .doc-header table {
            width: 100%;
            border-collapse: collapse;
            border: none;
        }

        .doc-header td {
            border: none;
            padding: 0;
            vertical-align: middle;
        }

        .brand-logo {
            width: 44px;
            height: 44px;
            object-fit: contain;
            display: inline-block;
            vertical-align: middle;
        }

        .brand-text-block {
            display: inline-block;
            vertical-align: middle;
            {{ app()->getLocale() === 'ar' ? 'margin-right: 12px;' : 'margin-left: 12px;' }}
        }

        .company-name {
            font-size: 20px;
            font-weight: 900;
            color: #0f172a;
            letter-spacing: -0.02em;
            line-height: 1.15;
        }

        .company-subtitle {
            font-size: 9.5px;
            font-weight: 500;
            color: #64748b;
            margin-top: 1px;
            letter-spacing: 0.02em;
            text-transform: uppercase;
        }

        .report-subject-title {
            font-size: 15px;
            font-weight: 800;
            color: #1e293b;
            line-height: 1.2;
        }

        .report-subject-period {
            font-size: 11px;
            font-weight: 700;
            color: #0b5497;
            margin-top: 2px;
        }

        .doc-metadata-table {
            border-collapse: collapse;
            font-size: 9.5px;
            color: #475569;
            margin-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }}: auto;
        }

        .doc-metadata-table td {
            padding: 2px 4px;
        }

        .doc-metadata-label {
            color: #64748b;
            font-weight: 600;
            text-align: {{ app()->getLocale() === 'ar' ? 'left' : 'right' }};
        }

        .doc-metadata-value {
            color: #0f172a;
            font-weight: 700;
            text-align: {{ app()->getLocale() === 'ar' ? 'right' : 'left' }};
        }

        /* ==========================================================================
           EXECUTIVE KPI TILES (High Clarity / Corporate Dashboard)
           ========================================================================== */
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin-bottom: 6px;
            table-layout: fixed;
        }

        .kpi-table td {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-top: 3px solid #64748b;
            border-radius: 4px;
            padding: 5px 8px;
            vertical-align: top;
        }

        .kpi-table td.kpi-primary {
            border-top-color: #0b5497;
            background: #f8fafc;
        }

        .kpi-table td.kpi-success {
            border-top-color: #059669;
            background: #f0fdf4;
        }

        .kpi-table td.kpi-danger {
            border-top-color: #dc2626;
            background: #fef2f2;
        }

        .kpi-label {
            font-size: 8.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            margin-bottom: 2px;
        }

        .kpi-value {
            font-size: 13px;
            font-weight: 900;
            color: #0f172a;
            line-height: 1.15;
        }

        .kpi-sub {
            font-size: 8px;
            font-weight: 600;
            color: #64748b;
            margin-top: 2px;
        }

        /* ==========================================================================
           FINANCIAL POSITION / TREASURY AUDIT STRIP
           ========================================================================== */
        .audit-strip {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 5px 10px;
            margin-bottom: 8px;
            font-size: 8.5px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .audit-strip table {
            width: 100%;
            border-collapse: collapse;
        }

        .audit-strip td {
            border: none;
            padding: 2px 6px;
            vertical-align: middle;
        }

        .badge-pill {
            display: inline-block;
            padding: 2px 8px;
            font-size: 9px;
            font-weight: 800;
            border-radius: 3px;
            letter-spacing: 0.02em;
        }

        .badge-navy {
            background: #0f172a;
            color: #ffffff;
        }

        .badge-success {
            background: #dcfce7;
            color: #15803d;
            border: 1px solid #86efac;
        }

        .badge-warning {
            background: #fef3c7;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        .badge-muted {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
        }

        /* ==========================================================================
           ACCOUNTING DATA TABLES
           ========================================================================== */
        .section-header {
            width: 100%;
            border-bottom: 1.5px solid #0f172a;
            margin-top: 8px;
            margin-bottom: 4px;
            padding-bottom: 2px;
            page-break-after: avoid;
            break-after: avoid;
        }

        .section-header table {
            width: 100%;
            border-collapse: collapse;
        }

        .section-header td {
            border: none;
            padding: 0;
            vertical-align: bottom;
        }

        .section-title {
            font-size: 10.5px;
            font-weight: 800;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.02em;
        }

        .section-count {
            font-size: 8.5px;
            font-weight: 600;
            color: #64748b;
        }

        .ledger-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5px;
            margin-bottom: 8px;
            background: #ffffff;
            page-break-inside: auto;
        }

        .ledger-table thead {
            display: table-header-group;
        }

        .ledger-table tfoot {
            display: table-footer-group;
        }

        .ledger-table tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .ledger-table th {
            background: #0f172a;
            color: #f8fafc;
            font-weight: 700;
            font-size: 8px;
            text-align: inherit;
            padding: 4px 6px;
            border: 1px solid #0f172a;
            letter-spacing: 0.01em;
            white-space: nowrap;
        }

        .ledger-table td {
            padding: 3.5px 6px;
            border: 1px solid #e2e8f0;
            color: #1e293b;
            vertical-align: middle;
        }

        .ledger-table tbody tr:nth-child(even) td {
            background: #f8fafc;
        }

        .ledger-table tfoot td {
            background: #f1f5f9;
            border-top: 2px solid #0f172a;
            border-bottom: 2px solid #0f172a;
            font-weight: 800;
            color: #0f172a;
            padding: 4px 6px;
        }

        .text-end {
            text-align: {{ app()->getLocale() === 'ar' ? 'left' : 'right' }} !important;
        }

        .text-center {
            text-align: center !important;
        }

        .text-start {
            text-align: {{ app()->getLocale() === 'ar' ? 'right' : 'left' }} !important;
        }

        .num-positive {
            color: #047857;
            font-weight: 700;
        }

        .num-negative {
            color: #dc2626;
            font-weight: 700;
        }

        .num-neutral {
            color: #0f172a;
            font-weight: 700;
        }

        /* ==========================================================================
           EXECUTIVE SIGN-OFF / AUDIT FOOTER (HR / Corporate Governance)
           ========================================================================== */
        .signatures-section {
            width: 100%;
            margin-top: 24px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .signatures-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 16px 0;
            table-layout: fixed;
        }

        .sign-box {
            border: 1px dashed #cbd5e1;
            background: #fafafa;
            border-radius: 4px;
            padding: 10px 14px;
            height: 80px;
            vertical-align: top;
        }

        .sign-title {
            font-size: 9px;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 30px;
        }

        .sign-line {
            border-top: 1px solid #94a3b8;
            font-size: 8.5px;
            color: #64748b;
            padding-top: 4px;
        }

        .doc-footer {
            width: 100%;
            border-top: 1px solid #cbd5e1;
            padding-top: 8px;
            margin-top: 14px;
            font-size: 8.5px;
            color: #64748b;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .doc-footer table {
            width: 100%;
            border-collapse: collapse;
        }

        .doc-footer td {
            border: none;
            padding: 0;
        }

        /* ==========================================================================
           PRINT ACTION CONTROLS (Screen Only)
           ========================================================================== */
        @media screen {
            body {
                background: #e2e8f0;
                padding: 24px 12px;
            }
            .report-wrapper {
                background: #ffffff;
                max-width: 1100px;
                padding: 32px 36px;
                box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.1);
                border-radius: 6px;
            }
        }

        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .report-wrapper {
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body @if(request('preview') == '1') onload="setTimeout(function(){ window.print(); }, 400);" @elseif(request('download') == '1' || !isset($headlessRendering)) onload="triggerDirectDownload();" @endif>

    <!-- Action Bar (Browser Screen Only) -->
    <div class="no-print" style="position:fixed;bottom:20px;left:50%;transform:translateX(-50%);z-index:9999;display:flex;gap:10px;box-shadow:0 8px 30px rgba(0,0,0,0.18);border-radius:10px;background:#ffffff;padding:8px 14px;border:1px solid #cbd5e1">
        <button type="button" onclick="triggerDirectDownload()" style="display:inline-flex;align-items:center;gap:6px;padding:9px 20px;background:#0b5497;color:#ffffff;font-size:12px;font-weight:700;border-radius:6px;border:none;cursor:pointer;font-family:'Cairo',sans-serif">
            <svg style="width:16px;height:16px" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10"/></svg>
            {{ app()->getLocale() === 'ar' ? 'تحميل تقرير PDF' : 'Download PDF' }}
        </button>
        <button type="button" onclick="window.print()" style="display:inline-flex;align-items:center;gap:6px;padding:9px 16px;background:#0f172a;color:#ffffff;font-size:12px;font-weight:700;border-radius:6px;border:none;cursor:pointer;font-family:'Cairo',sans-serif">
            <svg style="width:16px;height:16px" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            {{ app()->getLocale() === 'ar' ? 'طباعة' : 'Print' }}
        </button>
        <button type="button" onclick="window.close()" style="display:inline-flex;align-items:center;gap:4px;padding:9px 16px;background:#f1f5f9;color:#334155;font-size:12px;font-weight:600;border-radius:6px;border:none;cursor:pointer;font-family:'Cairo',sans-serif">
            {{ app()->getLocale() === 'ar' ? 'إغلاق' : 'Close' }}
        </button>
    </div>

    <script>
        async function triggerDirectDownload() {
            const element = document.querySelector('.report-wrapper');
            const filename = '{{ $filename ?? "report.pdf" }}';

            if (window.htmlToImage && window.jspdf) {
                try {
                    if (document.fonts && document.fonts.ready) {
                        await document.fonts.ready;
                    }
                    const dataUrl = await window.htmlToImage.toPng(element, {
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
                    return;
                } catch (e) {
                    console.error('htmlToImage failed, fallback to html2pdf', e);
                }
            }

            const opt = {
                margin:       [6, 8, 8, 8],
                filename:     filename,
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { 
                    scale: 2, 
                    useCORS: true, 
                    logging: false,
                    scrollX: 0,
                    scrollY: 0
                },
                jsPDF:        { unit: 'mm', format: 'a4', orientation: 'landscape' },
                pagebreak:    { 
                    mode: ['avoid-all', 'css', 'legacy'],
                    avoid: ['.kpi-table', '.audit-strip', '.signatures-section', '.section-header', 'tr', 'td']
                }
            };
            window.html2pdf().set(opt).from(element).save();
        }
    </script>

    <div class="report-wrapper">

        <!-- ===================================================================
             1. FORMAL EXECUTIVE HEADER / LETTERHEAD
             =================================================================== -->
        <div class="doc-header">
            <table>
                <tr>
                    <!-- Empty Branding Spacer (Logo & Safi removed as requested) -->
                    <td style="width: 33%;">
                    </td>

                    <!-- Document Title / Scope -->
                    <td style="width: 34%; text-align: center;">
                        <div class="report-subject-title">{{ $reportTitle }}</div>
                        <div class="report-subject-period">{{ $report->periodTitle }}</div>
                    </td>

                    <!-- Formal Audit Metadata -->
                    <td style="width: 33%; text-align: {{ app()->getLocale() === 'ar' ? 'left' : 'right' }};">
                        <table class="doc-metadata-table">
                            <tr>
                                <td class="doc-metadata-label">{{ app()->getLocale() === 'ar' ? 'الفترة:' : 'Period:' }}</td>
                                <td class="doc-metadata-value tabular-nums">{{ $report->startDate }} &rarr; {{ $report->endDate }}</td>
                            </tr>
                            <tr>
                                <td class="doc-metadata-label">{{ app()->getLocale() === 'ar' ? 'تاريخ التوليد:' : 'Generated:' }}</td>
                                <td class="doc-metadata-value tabular-nums">{{ date('Y-m-d H:i') }}</td>
                            </tr>
                            <tr>
                                <td class="doc-metadata-label">{{ app()->getLocale() === 'ar' ? 'حالة التقرير:' : 'Doc Status:' }}</td>
                                <td class="doc-metadata-value"><span class="badge-pill badge-navy">{{ app()->getLocale() === 'ar' ? 'معتمد رسمياً' : 'Official' }}</span></td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </div>

        <!-- ===================================================================
             2. EXECUTIVE FINANCIAL SUMMARY TILES
             =================================================================== -->
        <table class="kpi-table">
            <tr>
                <!-- Total Sales -->
                <td>
                    <div class="kpi-label">{{ __('safi.total_sales') }}</div>
                    <div class="kpi-value tabular-nums">{{ format_money($report->totalSalesReceived) }}</div>
                    <div class="kpi-sub">{{ __('safi.status_done') }}</div>
                </td>

                <!-- Gross Margin / Profit -->
                <td>
                    <div class="kpi-label">{{ __('safi.gross_profit') }}</div>
                    <div class="kpi-value tabular-nums {{ $report->grossProfit >= 0 ? 'num-positive' : 'num-negative' }}">
                        {{ format_money($report->grossProfit) }}
                    </div>
                    <div class="kpi-sub">
                        @php
                            $margin = $report->totalSalesReceived > 0 ? ($report->grossProfit / $report->totalSalesReceived) * 100 : 0;
                        @endphp
                        {{ app()->getLocale() === 'ar' ? 'هامش الربح:' : 'Margin:' }} {{ number_format($margin, 1) }}%
                    </div>
                </td>

                <!-- Operational Expenses & Other -->
                <td>
                    <div class="kpi-label">{{ __('safi.total_expenses') }}</div>
                    <div class="kpi-value tabular-nums {{ $report->totalExpenses > 0 ? 'num-negative' : '' }}">
                        {{ format_money($report->totalExpenses) }}
                    </div>
                    <div class="kpi-sub">
                        @if($report->otherIncome > 0)
                            + {{ format_money($report->otherIncome) }} {{ app()->getLocale() === 'ar' ? 'إيرادات' : 'revenue' }}
                        @else
                            {{ __('safi.operating_expenses') }}
                        @endif
                    </div>
                </td>

                <!-- Net Financial Outcome (Flagship Card) -->
                <td class="{{ $report->netProfit >= 0 ? 'kpi-success' : 'kpi-danger' }}">
                    <div class="kpi-label" style="color: {{ $report->netProfit >= 0 ? '#15803d' : '#b91c1c' }}">
                        {{ __('safi.net_profit') }}
                    </div>
                    <div class="kpi-value tabular-nums" style="color: {{ $report->netProfit >= 0 ? '#15803d' : '#b91c1c' }}; font-size: 17px;">
                        {{ format_money($report->netProfit) }}
                    </div>
                    <div class="kpi-sub" style="color: {{ $report->netProfit >= 0 ? '#166534' : '#991b1b' }}; font-weight: 700;">
                        {{ $report->netProfit >= 0 ? (app()->getLocale() === 'ar' ? 'صافي أرباح تشغيلية' : 'Net Operating Profit') : (app()->getLocale() === 'ar' ? 'عجز / صافي خسارة' : 'Net Deficit') }}
                    </div>
                </td>
            </tr>
        </table>

        <!-- ===================================================================
             3. LIQUIDITY & TREASURY AUDIT STRIP
             =================================================================== -->
        <div class="audit-strip">
            <table>
                <tr>
                    <td style="width: 25%;">
                        <span style="font-weight: 800; color: #0f172a;">{{ __('safi.treasury_balance') }}:</span>
                        <span class="badge-pill badge-navy tabular-nums" style="font-size: 10px; margin-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }}: 4px;">
                            {{ format_money($report->currentTreasuryBalance) }}
                        </span>
                    </td>
                    <td style="width: 45%; text-align: center;">
                        <span style="color: #64748b; font-weight: 600;">{{ app()->getLocale() === 'ar' ? 'التدفق خلال الفترة:' : 'Period Flow:' }}</span>
                        <span class="tabular-nums num-positive" style="margin: 0 4px;">+{{ format_money($report->treasuryCashIn) }} {{ app()->getLocale() === 'ar' ? 'نقد وارد' : 'cash in' }}</span>
                        <span style="color: #cbd5e1;">|</span>
                        <span class="tabular-nums num-negative" style="margin: 0 4px;">-{{ format_money($report->treasuryCashOut) }} {{ app()->getLocale() === 'ar' ? 'نقد صادر' : 'cash out' }}</span>
                        @if($report->treasuryChequesIn > 0 || $report->treasuryChequesOut > 0)
                            <span style="color: #cbd5e1;">|</span>
                            <span class="tabular-nums" style="color: #4338ca; margin: 0 4px;">{{ format_money($report->treasuryChequesIn - $report->treasuryChequesOut) }} {{ app()->getLocale() === 'ar' ? 'شيكات' : 'cheques' }}</span>
                        @endif
                    </td>
                    <td style="width: 30%; text-align: {{ app()->getLocale() === 'ar' ? 'left' : 'right' }};">
                        <span style="color: #64748b;">{{ __('safi.in_stock_count') }}:</span>
                        <strong style="color: #0f172a;" class="tabular-nums">{{ $report->inStockCount }}</strong>
                        <span style="color: #cbd5e1; margin: 0 2px;">|</span>
                        <span style="color: #64748b;">{{ __('safi.in_stock_cost') }}:</span>
                        <strong style="color: #0f172a;" class="tabular-nums">{{ format_money($report->inStockTotalCost) }}</strong>
                    </td>
                </tr>
            </table>
        </div>

        @php
            $sections = $sections ?? ['purchases', 'sales', 'expenses', 'incomes'];
            $showPurchases = in_array('purchases', $sections);
            $showSales = in_array('sales', $sections);
            $showExpenses = in_array('expenses', $sections);
            $showIncomes = in_array('incomes', $sections);
        @endphp

        <!-- ===================================================================
             4. PURCHASES AUDIT TABLE
             =================================================================== -->
        @if($showPurchases)
        <div class="section-header">
            <table>
                <tr>
                    <td class="section-title">{{ __('safi.purchases') }}</td>
                    <td class="text-end section-count">{{ count($report->purchasesDetails) }} {{ app()->getLocale() === 'ar' ? 'سجل مدخل' : 'entries' }}</td>
                </tr>
            </table>
        </div>
        <table class="ledger-table">
            <thead>
                <tr>
                    <th style="width: 26px;" class="text-center">#</th>
                    <th style="width: 20%;">{{ __('safi.purchase_item') }}</th>
                    <th style="width: 13%;">{{ __('safi.supplier') }}</th>
                    <th style="width: 13%;">{{ __('safi.customer') }}</th>
                    <th style="width: 10%;" class="text-end">{{ __('safi.purchase_price') }}</th>
                    <th style="width: 10%;" class="text-end">{{ __('safi.sale_price') }}</th>
                    <th style="width: 11%;">{{ __('safi.representative') }}</th>
                    <th style="width: 7%;" class="text-center">{{ __('safi.stock_status') }}</th>
                    <th style="width: 9%;">{{ __('safi.notes') }}</th>
                    <th style="width: 7%;" class="text-end">{{ __('safi.date') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($report->purchasesDetails as $index => $row)
                    <tr>
                        <td class="text-center tabular-nums" style="color: #64748b;">{{ $index + 1 }}</td>
                        <td>
                            <div style="font-weight: 700; color: #0f172a;">
                                {{ $row['item'] }}
                                @if(($row['quantity'] ?? 1) > 1)
                                    <span style="display: inline-block; padding: 1px 4px; border-radius: 4px; background: #e0f2fe; color: #0369a1; font-size: 8px; font-weight: 800;">
                                        ×{{ $row['quantity'] }}
                                    </span>
                                @endif
                            </div>
                            @if(!empty($row['invoice_no']))
                                <div style="font-size: 8px; color: #0b5497; font-weight: 600; margin-top: 1px;">
                                    {{ app()->getLocale() === 'ar' ? 'فاتورة:' : 'Inv:' }} {{ $row['invoice_no'] }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <div>{{ $row['from'] }}</div>
                        </td>
                        <td style="color: #475569;">{{ $row['to'] ?? '-' }}</td>
                        <td class="text-end tabular-nums num-neutral">
                            <div>{{ format_money($row['price']) }}</div>
                            @if(($row['quantity'] ?? 1) > 1 && !empty($row['unit_price']))
                                <div style="font-size: 7.5px; color: #94a3b8;">({{ format_money($row['unit_price']) }})</div>
                            @endif
                        </td>
                        <td class="text-end tabular-nums">{{ $row['sell_price'] !== null ? format_money($row['sell_price']) : '-' }}</td>
                        <td style="color: #334155; font-weight: 600;">
                            {{ !empty($row['representative']) ? $row['representative'] : '-' }}
                        </td>
                        <td class="text-center">
                            @if(($row['in_stock_count'] ?? ($row['is_in_stock'] ? 1 : 0)) > 0)
                                <span class="badge-pill badge-warning">
                                    @if(($row['quantity'] ?? 1) > 1)
                                        {{ $row['in_stock_count'] }}/{{ $row['quantity'] }} {{ __('safi.in_stock') }}
                                    @else
                                        {{ __('safi.in_stock') }}
                                    @endif
                                </span>
                            @else
                                <span class="badge-pill badge-muted">{{ __('safi.sold') }}</span>
                            @endif
                        </td>
                        <!-- Dedicated Notes Column -->
                        <td style="font-size: 8.5px; color: #475569; line-height: 1.35;">
                            @php
                                $displayNote = !empty($row['notes']) ? $row['notes'] : (!empty($row['invoice_notes']) ? $row['invoice_notes'] : '');
                                if (str_contains($displayNote, '| ملاحظة الفاتورة: ')) {
                                    $parts = explode('| ملاحظة الفاتورة: ', $displayNote);
                                    $displayNote = trim(end($parts));
                                }
                            @endphp
                            @if(!empty($displayNote))
                                <span>{{ $displayNote }}</span>
                            @else
                                <span style="color: #cbd5e1;">-</span>
                            @endif
                        </td>
                        <td class="text-end tabular-nums">
                            <div style="font-weight: 600; color: #0f172a;">{{ $row['date'] }}</div>
                            @if(!empty($row['time']))
                                <div style="font-size: 8px; color: #94a3b8;">{{ $row['time'] }}</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center" style="padding: 14px; color: #94a3b8;">{{ __('safi.no_records') }}</td>
                    </tr>
                @endforelse
            </tbody>
            @if(count($report->purchasesDetails) > 0)
                <tfoot>
                    <tr>
                        <td colspan="4" class="text-start" style="text-transform: uppercase;">{{ __('safi.total') }}</td>
                        <td class="text-end tabular-nums">{{ format_money($report->totalPurchasesPaid) }}</td>
                        <td class="text-end tabular-nums">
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
        @endif

        <!-- ===================================================================
             5. SALES AUDIT TABLE
             =================================================================== -->
        @if($showSales)
        <div class="section-header">
            <table>
                <tr>
                    <td class="section-title">{{ __('safi.sales') }}</td>
                    <td class="text-end section-count">{{ count($report->salesDetails) }} {{ app()->getLocale() === 'ar' ? 'سجل مدخل' : 'entries' }}</td>
                </tr>
            </table>
        </div>
        <table class="ledger-table">
            <thead>
                <tr>
                    <th style="width: 26px;" class="text-center">#</th>
                    <th style="width: 24%;">{{ __('safi.purchase_item') }}</th>
                    <th style="width: 14%;">{{ __('safi.supplier') }}</th>
                    <th style="width: 14%;">{{ __('safi.customer') }}</th>
                    <th style="width: 10%;" class="text-end">{{ __('safi.purchase_price') }}</th>
                    <th style="width: 10%;" class="text-end">{{ __('safi.sale_price') }}</th>
                    <th style="width: 8%;" class="text-end">{{ __('safi.piece_profit') }}</th>
                    <th style="width: 13%;">{{ __('safi.notes') }}</th>
                    <th style="width: 7%;" class="text-end">{{ __('safi.date') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($report->salesDetails as $index => $row)
                    <tr>
                        <td class="text-center tabular-nums" style="color: #64748b;">{{ $index + 1 }}</td>
                        <td>
                            <div style="font-weight: 700; color: #0f172a;">{{ $row['item'] }}</div>
                            @if(!empty($row['invoice_no']))
                                <div style="font-size: 8px; color: #0b5497; font-weight: 600; margin-top: 1px;">
                                    {{ app()->getLocale() === 'ar' ? 'فاتورة:' : 'Inv:' }} {{ $row['invoice_no'] }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <div>{{ $row['from'] }}</div>
                            @if(!empty($row['representative']))
                                <div style="font-size: 8px; color: #64748b; margin-top: 1px;">
                                    <span>{{ app()->getLocale() === 'ar' ? 'مندوب:' : 'Rep:' }}</span>
                                    <span style="font-weight: 600; color: #334155;">{{ $row['representative'] }}</span>
                                </div>
                            @endif
                        </td>
                        <td>
                            <div style="font-weight: 700; color: #0f172a;">{{ $row['to'] }}</div>
                            @if(!empty($row['customer_phone']))
                                <div style="font-size: 7.5px; color: #64748b;">{{ $row['customer_phone'] }}</div>
                            @endif
                            @if(!empty($row['payment_method']))
                                <div style="font-size: 7.5px; color: #0b5497; font-weight: 600;">
                                    @if($row['payment_method'] === 'cash') نقداً
                                    @elseif($row['payment_method'] === 'cliq') CliQ
                                    @elseif($row['payment_method'] === 'cheque') شيك
                                    @else ذمم / آجل
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td class="text-end tabular-nums" style="color: #475569;">{{ format_money($row['buy_price']) }}</td>
                        <td class="text-end tabular-nums num-neutral">{{ format_money($row['sell_price']) }}</td>
                        <td class="text-end tabular-nums num-positive">{{ format_money($row['profit']) }}</td>
                        <!-- Dedicated Notes Column -->
                        <td style="font-size: 8.5px; color: #475569; line-height: 1.35;">
                            @php
                                $displaySaleNote = !empty($row['notes']) ? $row['notes'] : (!empty($row['invoice_notes']) ? $row['invoice_notes'] : '');
                            @endphp
                            @if(!empty($displaySaleNote))
                                <span>{{ $displaySaleNote }}</span>
                            @else
                                <span style="color: #cbd5e1;">-</span>
                            @endif
                        </td>
                        <td class="text-end tabular-nums">
                            <div style="font-weight: 600; color: #0f172a;">{{ $row['sale_date'] }}</div>
                            @if(!empty($row['sale_time']))
                                <div style="font-size: 8px; color: #94a3b8;">{{ $row['sale_time'] }}</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center" style="padding: 14px; color: #94a3b8;">{{ __('safi.no_records') }}</td>
                    </tr>
                @endforelse
            </tbody>
            @if(count($report->salesDetails) > 0)
                <tfoot>
                    <tr>
                        <td colspan="4" class="text-start" style="text-transform: uppercase;">{{ __('safi.total') }}</td>
                        <td class="text-end tabular-nums">{{ format_money(array_sum(array_column($report->salesDetails, 'buy_price'))) }}</td>
                        <td class="text-end tabular-nums">{{ format_money(array_sum(array_column($report->salesDetails, 'sell_price'))) }}</td>
                        <td class="text-end tabular-nums num-positive">{{ format_money($report->grossProfit) }}</td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            @endif
        </table>
        @endif

        <!-- ===================================================================
             6. EXPENSES & INCOMES TABLES (Two-Column Layout for Efficiency)
             =================================================================== -->
        @if($showExpenses || $showIncomes)
        <table style="width: 100%; border-collapse: collapse; margin-top: 4px; border: none; table-layout: fixed;">
            <tr>
                @if($showExpenses)
                <td style="vertical-align: top; border: none; padding-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}: 8px; width: {{ $showIncomes ? '50%' : '100%' }};">
                    <div class="section-header">
                        <table>
                            <tr>
                                <td class="section-title">{{ __('safi.expenses') }}</td>
                                <td class="text-end section-count">{{ count($report->expensesDetails) }} {{ app()->getLocale() === 'ar' ? 'سجل' : 'items' }}</td>
                            </tr>
                        </table>
                    </div>
                    <table class="ledger-table">
                        <thead>
                            <tr>
                                <th style="width: 24px;" class="text-center">#</th>
                                <th>{{ __('safi.expense_title') }}</th>
                                <th>{{ __('safi.notes') }}</th>
                                <th style="width: 22%;" class="text-end">{{ __('safi.amount') }}</th>
                                <th style="width: 20%;" class="text-end">{{ __('safi.date') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($report->expensesDetails as $index => $row)
                                <tr>
                                    <td class="text-center tabular-nums" style="color: #64748b;">{{ $index + 1 }}</td>
                                    <td style="font-weight: 700; color: #0f172a;">{{ $row['title'] }}</td>
                                    <td style="color: #64748b;">{{ $row['notes'] ?: '-' }}</td>
                                    <td class="text-end tabular-nums num-negative">{{ format_money($row['amount']) }}</td>
                                    <td class="text-end tabular-nums">
                                        <div style="font-weight: 600;">{{ $row['date'] }}</div>
                                        @if(!empty($row['time']))
                                            <div style="font-size: 8px; color: #94a3b8;">{{ $row['time'] }}</div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center" style="padding: 12px; color: #94a3b8;">{{ __('safi.no_records') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if(count($report->expensesDetails) > 0)
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-start" style="text-transform: uppercase;">{{ __('safi.total') }}</td>
                                    <td class="text-end tabular-nums num-negative">{{ format_money($report->totalExpenses) }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </td>
                @endif

                @if($showIncomes)
                <td style="vertical-align: top; border: none; padding-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }}: 8px; width: {{ $showExpenses ? '50%' : '100%' }};">
                    <div class="section-header">
                        <table>
                            <tr>
                                <td class="section-title">{{ __('safi.other_incomes') }}</td>
                                <td class="text-end section-count">{{ count($report->incomesDetails) }} {{ app()->getLocale() === 'ar' ? 'سجل' : 'items' }}</td>
                            </tr>
                        </table>
                    </div>
                    <table class="ledger-table">
                        <thead>
                            <tr>
                                <th style="width: 24px;" class="text-center">#</th>
                                <th>{{ __('safi.income_title') }}</th>
                                <th>{{ __('safi.notes') }}</th>
                                <th style="width: 22%;" class="text-end">{{ __('safi.amount') }}</th>
                                <th style="width: 20%;" class="text-end">{{ __('safi.date') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($report->incomesDetails as $index => $row)
                                <tr>
                                    <td class="text-center tabular-nums" style="color: #64748b;">{{ $index + 1 }}</td>
                                    <td style="font-weight: 700; color: #0f172a;">{{ $row['title'] }}</td>
                                    <td style="color: #64748b;">{{ $row['notes'] ?: '-' }}</td>
                                    <td class="text-end tabular-nums num-positive">{{ format_money($row['amount']) }}</td>
                                    <td class="text-end tabular-nums">
                                        <div style="font-weight: 600;">{{ $row['date'] }}</div>
                                        @if(!empty($row['time']))
                                            <div style="font-size: 8px; color: #94a3b8;">{{ $row['time'] }}</div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center" style="padding: 12px; color: #94a3b8;">{{ __('safi.no_records') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if(count($report->incomesDetails) > 0)
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-start" style="text-transform: uppercase;">{{ __('safi.total') }}</td>
                                    <td class="text-end tabular-nums num-positive">{{ format_money($report->otherIncome) }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </td>
                @endif
            </tr>
        </table>
        @endif

        @if(!empty($report->employeesDetails))
        <!-- ===================================================================
             7b. EMPLOYEE PAYROLL & MOVEMENTS (Official Financial Report)
             =================================================================== -->
        <div class="section-header">
            <table>
                <tr>
                    <td class="section-title">شؤون ورواتب الموظفين (حركات المستحقات والصرف)</td>
                    <td class="text-end section-count">{{ count($report->employeesDetails) }} {{ app()->getLocale() === 'ar' ? 'سجل' : 'items' }}</td>
                </tr>
            </table>
        </div>
        <table class="ledger-table" style="margin-bottom: 8px;">
            <thead>
                <tr>
                    <th style="width: 24px;" class="text-center">#</th>
                    <th style="width: 18%;">اسم الموظف</th>
                    <th style="width: 14%;">المسمى الوظيفي</th>
                    <th style="width: 12%;">الهاتف</th>
                    <th style="width: 14%;">نوع العملية</th>
                    <th style="width: 12%;">طريقة الدفع</th>
                    <th style="width: 12%;" class="text-end">المبلغ</th>
                    <th style="width: 10%;">ملاحظات</th>
                    <th style="width: 8%;" class="text-end">التاريخ والوقت</th>
                </tr>
            </thead>
            <tbody>
                @forelse($report->employeesDetails as $index => $row)
                    <tr>
                        <td class="text-center tabular-nums" style="color: #64748b;">{{ $index + 1 }}</td>
                        <td style="font-weight: 700; color: #0f172a;">{{ $row['employee_name'] }}</td>
                        <td style="color: #475569;">{{ $row['job_title'] ?: '-' }}</td>
                        <td class="tabular-nums" style="color: #475569;">{{ $row['phone'] ?: '-' }}</td>
                        <td style="font-weight: 600; color: {{ in_array($row['type'], ['salary', 'advance', 'bonus']) ? '#b91c1c' : '#334155' }};">
                            {{ $row['type_label'] }}
                        </td>
                        <td style="color: #475569;">{{ $row['payment_method'] }}</td>
                        <td class="text-end tabular-nums {{ in_array($row['type'], ['salary', 'advance', 'bonus']) ? 'num-negative' : '' }}" style="font-weight: 700;">
                            {{ format_money($row['amount']) }}
                        </td>
                        <td style="color: #64748b;">{{ $row['notes'] ?: '-' }}</td>
                        <td class="text-end tabular-nums">
                            <div style="font-weight: 600;">{{ $row['date'] }}</div>
                            @if(!empty($row['time']))
                                <div style="font-size: 8px; color: #94a3b8;">{{ $row['time'] }}</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center" style="padding: 12px; color: #94a3b8;">{{ __('safi.no_records') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        @endif

        <!-- ===================================================================
             8. FORMAL DOCUMENT AUDIT FOOTER
             =================================================================== -->
        <div class="doc-footer">
            <table>
                <tr>
                    <td style="width: 50%;">
                        {{ __('safi.app_name') }} &copy; {{ date('Y') }} — {{ app()->getLocale() === 'ar' ? 'تقرير مالي وإداري رسمي تم إنشاؤه عبر النظام.' : 'Official Financial & Management Report Generated by System.' }}
                    </td>
                    <td style="width: 50%; text-align: {{ app()->getLocale() === 'ar' ? 'left' : 'right' }};">
                        {{ app()->getLocale() === 'ar' ? 'وثيقة سرية للأغراض الداخلية والتدقيق فقط' : 'Confidential — For Internal & Auditing Purposes Only' }}
                    </td>
                </tr>
            </table>
        </div>

    </div>
</body>
</html>
