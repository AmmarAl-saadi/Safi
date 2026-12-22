<x-app-layout>
    <x-slot name="header">
        {{ __('safi.purchases_title') }}
    </x-slot>

    <!-- Top Exact ERP Invoice Form & Always-Visible Filter Bar -->
    <div class="mb-6 space-y-4" x-data="{
        supplierQuery: '{{ old('from_party_name') }}',
        supplierOpen: false,
        parties: {{ json_encode($parties->pluck('name')) }},
        distinctItems: {{ json_encode($distinctItems ?? []) }},
        filterSearchOpen: false,
        payMethod: '{{ old('payment_method', 'cash') }}',
        shipping: 0,
        extraDiscount: 0,
        rows: [
            { item: '', description: '', quantity: '', rate: '', taxPercent: '', discount: '', openItems: false }
        ],
        addRow() {
            this.rows.push({ item: '', description: '', quantity: '', rate: '', taxPercent: '', discount: '', openItems: false });
        },
        removeRow(index) {
            if (this.rows.length > 1) {
                this.rows.splice(index, 1);
            }
        },
        rowTax(row) {
            const base = (parseFloat(row.quantity) || 0) * (parseFloat(row.rate) || 0);
            const tp = parseFloat(row.taxPercent) || 0;
            return (base * tp) / 100;
        },
        rowAmount(row) {
            const base = (parseFloat(row.quantity) || 0) * (parseFloat(row.rate) || 0);
            const tax = this.rowTax(row);
            const disc = parseFloat(row.discount) || 0;
            return Math.max(0, (base + tax) - disc);
        },
        get totalTax() {
            return this.rows.reduce((sum, r) => sum + this.rowTax(r), 0);
        },
        get totalDiscount() {
            return this.rows.reduce((sum, r) => sum + (parseFloat(r.discount) || 0), 0);
        },
        get subtotal() {
            return this.rows.reduce((sum, r) => sum + this.rowAmount(r), 0);
        },
        get grandTotal() {
            return this.subtotal;
        },
        invoiceNotes: '{{ old('invoice_notes') }}',
        representative: '{{ old('representative') }}',
    }">
        <!-- Search & Filter Toggle Bar -->
        <div class="flex items-center justify-between px-1">
            <div class="flex items-center gap-3 text-xs font-bold text-slate-500">
                <div>
                    <span>{{ app()->getLocale() === 'ar' ? 'عدد الفواتير:' : 'Invoices Count:' }}</span>
                    <span class="text-slate-800 font-extrabold text-sm">{{ $invoices->total() }}</span>
                </div>
                <span class="text-slate-300">|</span>
                <div>
                    <span>{{ __('safi.total') }}:</span>
                    <span class="text-emerald-700 font-extrabold text-sm">{{ format_money($totalFiltered) }}</span>
                </div>
            </div>
            <button type="button" @click="showSearch = !showSearch" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 shadow-2xs transition cursor-pointer" :class="showSearch ? 'bg-slate-100 border-slate-300' : ''">
                <svg class="w-3.5 h-3.5 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <span>{{ __('safi.search') }} / {{ __('safi.filter') }}</span>
            </button>
        </div>

        <!-- Exact ERP Invoice Form Card -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 text-slate-800">
            <form id="purchase-invoice-form" method="POST" action="{{ route('purchases.bulk_store') }}" class="space-y-6">
                @csrf

                <!-- Bill To & Representative Section -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 max-w-3xl">
                    <!-- Bill To Section (Client / Supplier Info) -->
                    <div class="space-y-3.5">
                        <div class="flex items-center gap-3">
                            <span class="text-sm font-bold text-slate-700">{{ app()->getLocale() === 'ar' ? 'بيانات المورد (فاتورة الشراء)' : 'Bill To' }}</span>
                            <a href="{{ route('parties.create') }}" class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold text-white bg-[#7F0A2B] hover:bg-[#66001F] transition shadow-xs">
                                <span>+</span>
                                <span>{{ app()->getLocale() === 'ar' ? 'إضافة مورد / عميل' : 'Add Client' }}</span>
                            </a>
                        </div>

                        <!-- Search Supplier / Client -->
                        <div class="relative" @click.away="supplierOpen = false">
                            <label class="block text-xs font-bold text-slate-600 mb-1">
                                {{ app()->getLocale() === 'ar' ? 'اسم المورد (المشتَرى منه)' : 'Search Client' }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="from_party_name" x-model="supplierQuery" @focus="supplierOpen = true" @input="supplierOpen = true" required placeholder="{{ app()->getLocale() === 'ar' ? 'اكتب اسم المورد للبحث أو الاختيار...' : 'Enter Customer Name or Mobile Number to search' }}" autocomplete="off" class="w-full text-xs rounded-lg border-slate-300 focus:border-[#7F0A2B] focus:ring-[#7F0A2B] shadow-2xs py-2 px-3 text-slate-800 font-semibold" />
                            
                            <div x-show="supplierOpen && parties.filter(p => p.toLowerCase().includes(supplierQuery.toLowerCase())).length > 0" class="absolute z-50 w-full mt-1 bg-white border border-slate-200 rounded-lg shadow-xl custom-scroll-menu" style="display: none; max-height: 220px; overflow-y: scroll !important; padding: 4px; box-sizing: border-box;">
                                <template x-for="name in parties.filter(p => p.toLowerCase().includes(supplierQuery.toLowerCase()))" :key="name">
                                    <div @click="supplierQuery = name; supplierOpen = false" class="custom-scroll-item px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-ocean-50 hover:text-[#66001F] cursor-pointer transition border-b border-slate-50 last:border-0 flex items-center justify-between">
                                        <span x-text="name"></span>
                                        <span class="text-[10px] text-slate-400">{{ app()->getLocale() === 'ar' ? 'مورد' : 'Supplier' }}</span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Representative Field (اسم المندوب) -->
                    <div class="space-y-3.5">
                        <div class="flex items-center gap-3">
                            <span class="text-sm font-bold text-slate-700">{{ app()->getLocale() === 'ar' ? 'المندوب المسؤول' : 'Representative' }}</span>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">
                                {{ app()->getLocale() === 'ar' ? 'اسم المندوب' : 'Representative Name' }} <span class="text-slate-400 font-normal">({{ app()->getLocale() === 'ar' ? 'اختياري' : 'Optional' }})</span>
                            </label>
                            <input type="text" name="representative" x-model="representative" placeholder="{{ app()->getLocale() === 'ar' ? 'اكتب اسم المندوب إن وجد...' : 'Enter representative name...' }}" autocomplete="off" class="w-full text-xs rounded-lg border-slate-300 focus:border-[#7F0A2B] focus:ring-[#7F0A2B] shadow-2xs py-2 px-3 text-slate-800 font-semibold" />
                        </div>
                    </div>
                </div>

                <!-- ERP Items Table (Exact Cyan Header & Column Layout) -->
                <div class="border border-slate-300 rounded-xl overflow-hidden shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="w-full text-start text-xs border-collapse">
                            <thead>
                                <tr style="background-color: #7F0A2B !important;" class="text-white font-black text-center text-xs">
                                    <th style="background-color: #7F0A2B !important; color: #ffffff !important; padding: 8px 10px !important;" class="text-start font-black border-r rtl:border-l rtl:border-r-0 border-white/20 min-w-[200px]">
                                        {{ app()->getLocale() === 'ar' ? 'اسم الصنف / القطعة' : 'Item Name' }}
                                    </th>
                                    <th style="background-color: #7F0A2B !important; color: #ffffff !important; padding: 8px 4px !important;" class="font-black border-r rtl:border-l rtl:border-r-0 border-white/20 w-16">
                                        {{ app()->getLocale() === 'ar' ? 'الكمية' : 'Quantity' }}
                                    </th>
                                    <th style="background-color: #7F0A2B !important; color: #ffffff !important; padding: 8px 4px !important;" class="font-black border-r rtl:border-l rtl:border-r-0 border-white/20 w-24">
                                        {{ app()->getLocale() === 'ar' ? 'السعر' : 'Rate' }}
                                    </th>
                                    <th style="background-color: #7F0A2B !important; color: #ffffff !important; padding: 8px 4px !important;" class="font-black border-r rtl:border-l rtl:border-r-0 border-white/20 w-20">
                                        {{ app()->getLocale() === 'ar' ? 'الضريبة (%)' : 'Tax(%)' }}
                                    </th>
                                    <th style="background-color: #7F0A2B !important; color: #ffffff !important; padding: 8px 4px !important;" class="font-black border-r rtl:border-l rtl:border-r-0 border-white/20 w-20">
                                        {{ app()->getLocale() === 'ar' ? 'الضريبة' : 'Tax' }}
                                    </th>
                                    <th style="background-color: #7F0A2B !important; color: #ffffff !important; padding: 8px 4px !important;" class="font-black border-r rtl:border-l rtl:border-r-0 border-white/20 w-24">
                                        {{ app()->getLocale() === 'ar' ? 'الخصم' : 'Discount' }}
                                    </th>
                                    <th style="background-color: #7F0A2B !important; color: #ffffff !important; padding: 8px 4px !important;" class="font-black border-r rtl:border-l rtl:border-r-0 border-white/20 w-24">
                                        {{ app()->getLocale() === 'ar' ? 'المجموع' : 'Amount' }}
                                    </th>
                                    <th style="background-color: #7F0A2B !important; color: #ffffff !important; padding: 8px 4px !important;" class="font-black w-12">
                                        {{ app()->getLocale() === 'ar' ? 'إجراء' : 'Action' }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white">
                                <template x-for="(row, index) in rows" :key="index">
                                    <tr class="hover:bg-ocean-50/20 transition">
                                        <!-- Item Name & Discreet Compact Description Sub-row with Search/Dropdown Suggestions -->
                                        <td class="p-2.5 align-top">
                                            <div class="relative" @click.away="row.openItems = false">
                                                <div class="rounded-lg border border-slate-300 focus-within:border-[#7F0A2B] focus-within:ring-1 focus-within:ring-[#7F0A2B]/30 bg-white shadow-2xs overflow-hidden transition" style="border: 1px solid #D8CBB4 !important; border-radius: 8px !important;">
                                                    <input type="text" :name="'items[' + index + '][item]'" x-model="row.item" @focus="row.openItems = true" @input="row.openItems = true" autocomplete="off" required placeholder="{{ app()->getLocale() === 'ar' ? 'اسم الصنف أو القطعة...' : 'Enter Product name or Code' }}" style="border: none !important; box-shadow: none !important; min-width: 100% !important; width: 100% !important; padding: 7px 10px !important; font-size: 13px !important; font-weight: 700 !important; background: transparent !important; margin: 0 !important; border-radius: 0 !important; outline: none !important;" />
                                                    <div style="border-top: 1px dashed #E9E0CE !important; background-color: #FEFCEF !important; padding: 3px 10px !important;">
                                                        <input type="text" :name="'items[' + index + '][description]'" x-model="row.description" placeholder="{{ app()->getLocale() === 'ar' ? 'وصف أو ملاحظة إضافية (اختياري)...' : 'Description / note (Optional)' }}" style="border: none !important; box-shadow: none !important; min-width: 0 !important; width: 100% !important; padding: 2px 0 !important; font-size: 10.5px !important; color: #7D6B71 !important; background: transparent !important; margin: 0 !important; border-radius: 0 !important; outline: none !important;" />
                                                    </div>
                                                </div>

                                                <!-- Suggestions Dropdown for Items previously purchased -->
                                                <div x-show="row.openItems && distinctItems.filter(i => i.toLowerCase().includes((row.item || '').toLowerCase())).length > 0" class="absolute z-50 w-full mt-1 bg-white border border-slate-200 rounded-lg shadow-xl custom-scroll-menu" style="display: none; max-height: 220px; overflow-y: scroll !important; padding: 4px; box-sizing: border-box;">
                                                    <template x-for="savedItem in distinctItems.filter(i => i.toLowerCase().includes((row.item || '').toLowerCase()))" :key="savedItem">
                                                        <div @click="row.item = savedItem; row.openItems = false" class="custom-scroll-item px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-ocean-50 hover:text-[#66001F] cursor-pointer transition border-b border-slate-50 last:border-0 flex items-center justify-between">
                                                            <span x-text="savedItem"></span>
                                                            <span class="text-[10px] text-slate-400">{{ app()->getLocale() === 'ar' ? 'صنف سابق' : 'Item' }}</span>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Quantity -->
                                        <td class="p-1.5 align-top text-center">
                                            <input type="number" min="1" step="1" :name="'items[' + index + '][quantity]'" x-model="row.quantity" placeholder="1" class="w-full text-xs text-center rounded-lg border-slate-300 py-2 px-1 font-bold text-slate-800 focus:border-[#7F0A2B] focus:ring-2 focus:ring-[#7F0A2B]/20 shadow-2xs" />
                                        </td>

                                        <!-- Rate -->
                                        <td class="p-1.5 align-top text-center">
                                            <input type="number" step="0.001" min="0" :name="'items[' + index + '][price]'" x-model="row.rate" required placeholder="0.000" class="w-full text-xs text-center rounded-lg border-slate-300 py-2 px-1 font-bold text-slate-800 focus:border-[#7F0A2B] focus:ring-2 focus:ring-[#7F0A2B]/20 shadow-2xs" />
                                        </td>

                                        <!-- Tax(%) -->
                                        <td class="p-1.5 align-top text-center">
                                            <input type="number" step="0.1" min="0" :name="'items[' + index + '][tax_percent]'" x-model="row.taxPercent" placeholder="0" class="w-full text-xs text-center rounded-lg border-slate-300 py-2 px-1 font-semibold text-slate-700 focus:border-[#7F0A2B] focus:ring-2 focus:ring-[#7F0A2B]/20 shadow-2xs" />
                                        </td>

                                        <!-- Tax (Calculated Value) -->
                                        <td class="p-1.5 align-top text-center pt-4 font-bold text-slate-700">
                                            <span x-text="rowTax(row).toFixed(3)">0.000</span>
                                        </td>

                                        <!-- Discount -->
                                        <td class="p-1.5 align-top text-center">
                                            <div class="relative">
                                                <input type="number" step="0.001" min="0" :name="'items[' + index + '][discount]'" x-model="row.discount" placeholder="0" class="w-full text-xs text-center rounded-lg border-slate-300 py-2 px-1 ltr:pr-5 rtl:pl-5 font-semibold text-slate-700 focus:border-[#7F0A2B] focus:ring-2 focus:ring-[#7F0A2B]/20 shadow-2xs" />
                                                <span class="absolute ltr:right-1.5 rtl:left-1.5 top-2 text-[9px] text-slate-400 font-black">JD</span>
                                            </div>
                                        </td>

                                        <!-- Amount -->
                                        <td class="p-1.5 align-top text-center pt-4 font-black text-slate-900 text-xs">
                                            <span x-text="rowAmount(row).toFixed(3)">0.000</span>
                                        </td>

                                        <!-- Action (Delete Row) -->
                                        <td class="p-1.5 align-top text-center pt-3">
                                            <button type="button" @click="removeRow(index)" :disabled="rows.length === 1" class="p-1 rounded-lg text-rose-500 hover:text-white hover:bg-rose-600 disabled:opacity-20 disabled:hover:bg-transparent disabled:hover:text-rose-500 disabled:cursor-not-allowed transition" title="{{ app()->getLocale() === 'ar' ? 'حذف السطر' : 'Remove Row' }}">
                                                <svg class="w-4 h-4 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <!-- + Add Row Bar (High-Contrast Guaranteed Button) -->
                    <div class="p-3.5 bg-slate-100/90 border-t border-slate-200 flex items-center justify-between">
                        <button type="button" @click="addRow()" style="background-color: #00c58a !important; color: #ffffff !important; border: 1px solid #00ad79 !important; display: inline-flex !important; align-items: center !important; gap: 8px !important; padding: 8px 20px !important; border-radius: 8px !important; font-weight: 800 !important; font-size: 13px !important; box-shadow: 0 2px 6px rgba(0, 197, 138, 0.35) !important; cursor: pointer !important;">
                            <span style="font-size: 16px; font-weight: 900; line-height: 1;">+</span>
                            <span>{{ app()->getLocale() === 'ar' ? 'إضافة سطر جديد' : 'Add Row' }}</span>
                        </button>
                        <span class="text-xs text-slate-500 font-bold">
                            {{ app()->getLocale() === 'ar' ? 'عدد البنود:' : 'Items Count:' }} <strong class="text-slate-800" x-text="rows.length"></strong>
                        </span>
                    </div>
                </div>

                <!-- Bottom Layout: Left (Payment Terms) & Right (Totals & Generate Invoice) -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-end pt-2">
                    <!-- Left Column: Payment Terms & Invoice Notes -->
                    <div class="lg:col-span-6 space-y-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">
                                {{ __('safi.payment_method') }} <span class="text-rose-500">*</span>
                            </label>
                            <select name="payment_method" x-model="payMethod" class="w-full text-xs rounded-lg border-slate-300 bg-white py-2 px-3 shadow-2xs text-slate-800 font-semibold focus:border-[#7F0A2B] focus:ring-[#7F0A2B]">
                                <option value="cash">💵 {{ __('safi.cash') }} (من الصندوق)</option>
                                <option value="cliq">⚡ {{ __('safi.cliq') }} (من الصندوق)</option>
                                <option value="cheque">📝 {{ __('safi.cheque') }} (شيك من الصندوق)</option>
                                <option value="credit">⏳ {{ __('safi.credit') }} (ذمم / آجل)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">
                                {{ app()->getLocale() === 'ar' ? 'ملاحظات الفاتورة' : 'Invoice Notes' }}
                            </label>
                            <textarea name="invoice_notes" x-model="invoiceNotes" rows="2" placeholder="{{ app()->getLocale() === 'ar' ? 'اكتب ملاحظات عامة حول الفاتورة...' : 'Enter notes for this invoice...' }}" class="w-full text-xs rounded-lg border-slate-300 bg-white py-2 px-3 shadow-2xs text-slate-800 font-medium focus:border-[#7F0A2B] focus:ring-[#7F0A2B] resize-none" style="min-width: 100% !important; border: 1px solid #D8CBB4 !important; border-radius: 8px !important;"></textarea>
                        </div>
                    </div>

                    <!-- Right Column: Exact Totals Table & Green Generate Invoice Button -->
                    <div class="lg:col-span-6 space-y-2">
                        <div class="flex items-center justify-between text-xs py-1">
                            <span class="font-bold text-slate-600">{{ app()->getLocale() === 'ar' ? 'إجمالي الضريبة' : 'Total Tax' }}</span>
                            <span class="font-bold text-slate-800" x-text="totalTax.toFixed(3) + ' JOD'">0.000 JOD</span>
                        </div>

                        <div class="flex items-center justify-between text-xs py-1">
                            <span class="font-bold text-slate-600">{{ app()->getLocale() === 'ar' ? 'إجمالي الخصم' : 'Total Discount' }}</span>
                            <span class="font-bold text-slate-800" x-text="totalDiscount.toFixed(3) + ' JOD'">0.000 JOD</span>
                        </div>

                        <div class="flex items-center justify-between text-sm py-2 border-t border-slate-200 mt-2">
                            <span class="font-black text-slate-800">{{ app()->getLocale() === 'ar' ? 'الإجمالي الكلي (JD)' : 'Grand Total (JD)' }}</span>
                            <input type="text" readonly :value="grandTotal.toFixed(3) + ' JOD'" class="w-36 text-sm text-center rounded border-slate-200 bg-slate-50 py-1.5 px-2 font-black text-slate-900 cursor-not-allowed" />
                        </div>

                        <div class="pt-3 flex flex-wrap items-center justify-end gap-2">
                            <button type="submit" style="background-color: #66001F !important; color: #ffffff !important; border: 1px solid #52001A !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; gap: 8px !important; padding: 10px 24px !important; border-radius: 8px !important; font-weight: 800 !important; font-size: 13px !important; box-shadow: 0 2px 8px rgba(11, 84, 151, 0.35) !important; cursor: pointer !important;">
                                <svg style="width: 16px; height: 16px; flex-shrink: 0;" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>{{ app()->getLocale() === 'ar' ? 'حفظ الفاتورة (Save)' : 'Save Invoice' }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

    <!-- Always-Visible Filter & Date Search Bar (Placed directly above the Purchases Table) -->
    <div class="mb-4 bg-white p-4 rounded-2xl border border-slate-200/90 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-3 border-b border-slate-100 pb-3">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#66001F]"></span>
                <h3 class="text-xs font-bold text-slate-800">
                    {{ app()->getLocale() === 'ar' ? 'البحث والفلترة حسب التاريخ' : 'Search & Filter by Date' }}
                </h3>
            </div>
            <div class="flex items-center gap-3 text-xs">
                <span class="px-2.5 py-1 rounded-lg bg-slate-100 font-bold text-slate-700">
                    {{ app()->getLocale() === 'ar' ? 'عدد الفواتير المعروضة:' : 'Invoices Count:' }}
                    <strong class="text-[#66001F] font-black text-sm">{{ $invoices->total() }}</strong>
                </span>
                <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold">
                    {{ app()->getLocale() === 'ar' ? 'إجمالي المشتريات:' : 'Total Purchases:' }}
                    <strong class="font-black">{{ format_money($totalFiltered) }}</strong>
                </span>
            </div>
        </div>

        <form method="GET" action="{{ route('purchases.index') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-7 gap-3 items-end">
            <div class="relative" x-data="{ filterSearchQuery: '{{ $search }}', filterOpen: false }" @click.away="filterOpen = false">
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">{{ __('safi.search') }}</label>
                <input type="text" name="search" x-model="filterSearchQuery" @focus="filterOpen = true" @input="filterOpen = true" placeholder="{{ __('safi.purchase_item') }}..." autocomplete="off" class="w-full text-xs rounded-xl border-slate-300 bg-white focus:border-[#66001F] focus:ring-[#66001F]" />

                <div x-show="filterOpen && distinctItems.filter(i => i.toLowerCase().includes((filterSearchQuery || '').toLowerCase())).length > 0" class="absolute z-50 w-full mt-1 bg-white border border-slate-200 rounded-lg shadow-xl custom-scroll-menu" style="display: none; max-height: 220px; overflow-y: scroll !important; padding: 4px; box-sizing: border-box; min-width: 200px;">
                    <template x-for="item in distinctItems.filter(i => i.toLowerCase().includes((filterSearchQuery || '').toLowerCase()))" :key="item">
                        <div @click="filterSearchQuery = item; filterOpen = false" class="custom-scroll-item px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-ocean-50 hover:text-[#66001F] cursor-pointer transition border-b border-slate-50 last:border-0 flex items-center justify-between">
                            <span x-text="item"></span>
                            <span class="text-[10px] text-slate-400">{{ app()->getLocale() === 'ar' ? 'صنف سابق' : 'Item' }}</span>
                        </div>
                    </template>
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">{{ __('safi.supplier') }}</label>
                <select name="from_party_id" class="w-full text-xs rounded-xl border-slate-300 bg-white focus:border-[#66001F] focus:ring-[#66001F]">
                    <option value="">{{ __('safi.all') }}</option>
                    @foreach($parties as $p)
                        <option value="{{ $p->id }}" {{ $partyId == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">{{ __('safi.status') }}</label>
                <select name="status" class="w-full text-xs rounded-xl border-slate-300 bg-white focus:border-[#66001F] focus:ring-[#66001F]">
                    <option value="">{{ __('safi.all') }}</option>
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>{{ __('safi.status_pending') }}</option>
                    <option value="done" {{ $status === 'done' ? 'selected' : '' }}>{{ __('safi.status_done') }}</option>
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">{{ __('safi.stock_status') }}</label>
                <select name="stock" class="w-full text-xs rounded-xl border-slate-300 bg-white focus:border-[#66001F] focus:ring-[#66001F]">
                    <option value="">{{ __('safi.all') }}</option>
                    <option value="in_stock" {{ $stock === 'in_stock' ? 'selected' : '' }}>{{ __('safi.in_stock') }}</option>
                    <option value="sold" {{ $stock === 'sold' ? 'selected' : '' }}>{{ __('safi.sold') }}</option>
                </select>
            </div>

            <div class="bg-ocean-50/60 p-1.5 rounded-xl border border-ocean-100">
                <label class="block text-[10px] font-bold text-[#66001F] uppercase mb-1">📅 {{ __('safi.date_from') }}</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full text-xs rounded-lg border-ocean-200 bg-white focus:border-[#66001F] focus:ring-[#66001F] font-semibold" />
            </div>

            <div class="bg-ocean-50/60 p-1.5 rounded-xl border border-ocean-100">
                <label class="block text-[10px] font-bold text-[#66001F] uppercase mb-1">📅 {{ __('safi.date_to') }}</label>
                <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full text-xs rounded-lg border-ocean-200 bg-white focus:border-[#66001F] focus:ring-[#66001F] font-semibold" />
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" style="background-color: #66001F !important; color: #ffffff !important;" class="flex-1 py-2.5 hover:bg-[#52001A] text-white text-xs font-bold rounded-xl shadow-sm transition flex items-center justify-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    <span>{{ __('safi.filter') }}</span>
                </button>
                <a href="{{ route('purchases.index') }}" class="px-3 py-2.5 text-xs text-slate-500 hover:text-slate-800 bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-xl transition font-semibold">
                    {{ __('safi.reset') }}
                </a>
            </div>
        </form>
    </div>

    <!-- Purchases Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-start">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-2.5 py-3 text-start w-8">#</th>
                        <th class="px-2.5 py-3 text-start min-w-[140px]">{{ app()->getLocale() === 'ar' ? 'الفاتورة / الأصناف' : 'Invoice / Items' }}</th>
                        <th class="px-2.5 py-3 text-start min-w-[110px]">{{ __('safi.supplier') }}</th>
                        <th class="px-2.5 py-3 text-start whitespace-nowrap">{{ __('safi.customer') }}</th>
                        <th class="px-2.5 py-3 text-start whitespace-nowrap">{{ __('safi.purchase_price') }}</th>
                        <th class="px-2.5 py-3 text-start whitespace-nowrap">{{ __('safi.sale_price') }}</th>
                        <th class="px-2.5 py-3 text-start whitespace-nowrap">{{ __('safi.date') }}</th>
                        <th class="px-2.5 py-3 text-start min-w-[110px]">{{ __('safi.notes') }}</th>
                        <th class="px-2.5 py-3 text-center whitespace-nowrap">{{ __('safi.stock_status') }}</th>
                        <th class="px-2.5 py-3 text-center whitespace-nowrap">{{ __('safi.status') }}</th>
                        <th class="px-2.5 py-3 text-center whitespace-nowrap w-28">{{ __('safi.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($invoices as $row)
                        <tr class="hover:bg-slate-50/60 transition align-top">
                            <td class="px-2.5 py-3 text-xs text-slate-400">{{ $loop->iteration + ($invoices->currentPage() - 1) * $invoices->perPage() }}</td>
                            <td class="px-2.5 py-3">
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-[10px] font-black text-slate-600 mb-1.5">
                                    {{ app()->getLocale() === 'ar' ? 'فاتورة' : 'Invoice' }} {{ $row['invoice_no'] }}
                                </span>

                                @foreach(array_slice($row['lines'], 0, 3) as $line)
                                    <div class="flex items-center gap-1.5 flex-wrap leading-tight mb-0.5">
                                        <span class="font-bold text-slate-900">{{ $line['item'] }}</span>
                                        <span class="px-1.5 py-0.5 rounded bg-ocean-50 border border-ocean-200 text-ocean-700 text-[10px] font-black">×{{ $line['quantity'] }}</span>
                                        <span class="text-[10px] text-slate-400 font-semibold">{{ format_money($line['unit_price']) }}</span>
                                    </div>
                                @endforeach

                                @if(count($row['lines']) > 3)
                                    <span class="text-[10px] text-slate-400 font-bold">+{{ count($row['lines']) - 3 }} {{ app()->getLocale() === 'ar' ? 'أصناف أخرى' : 'more items' }}</span>
                                @endif
                            </td>
                            <td class="px-2.5 py-3 text-xs font-semibold text-slate-800">
                                @if($row['fromParty'])
                                    <a href="{{ route('parties.show', $row['fromParty']) }}" class="hover:text-[#66001F] hover:underline">
                                        {{ $row['fromParty']->name }}
                                    </a>
                                @else
                                    <span class="text-slate-400 font-normal">—</span>
                                @endif
                                @if(!empty($row['representative']))
                                    <div class="text-[10px] text-slate-500 font-normal mt-0.5">
                                        <span class="text-slate-400">{{ app()->getLocale() === 'ar' ? 'المندوب:' : 'Rep:' }}</span>
                                        <span class="font-semibold text-slate-700">{{ $row['representative'] }}</span>
                                    </div>
                                @endif
                            </td>
                            <td class="px-2.5 py-3 text-xs whitespace-nowrap">
                                @if($row['customers']->isEmpty())
                                    <span class="text-slate-400 font-normal">—</span>
                                @else
                                    @php $firstCustomer = $row['customers']->first(); @endphp
                                    @if($firstCustomer)
                                        <a href="{{ route('parties.show', $firstCustomer) }}" class="font-semibold text-slate-800 hover:text-[#66001F] hover:underline">
                                            {{ $firstCustomer->name }}
                                        </a>
                                    @else
                                        <span class="text-slate-400 font-normal">—</span>
                                    @endif
                                    @if($row['customers']->count() > 1)
                                        <span class="text-[10px] text-slate-400 block">+{{ $row['customers']->count() - 1 }}</span>
                                    @endif
                                @endif
                            </td>
                            <td class="px-2.5 py-3 font-bold text-slate-900 whitespace-nowrap">
                                <div>{{ format_money($row['total']) }}</div>
                                @if($row['payment'])
                                    @if($row['payment']->isCash())
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700 mt-0.5">
                                            💵 {{ __('safi.paid_via_cash') }}
                                        </span>
                                    @elseif($row['payment']->isCliq())
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-purple-50 text-purple-700 border border-purple-200 mt-0.5">
                                            ⚡ {{ __('safi.paid_via_cliq') }}
                                        </span>
                                    @elseif($row['payment']->isCheque())
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-ocean-50 text-ocean-700 border border-ocean-200 mt-0.5" title="رقم الشيك: {{ $row['payment']->cheque_number }}">
                                            📝 {{ __('safi.paid_via_cheque') }} #{{ $row['payment']->cheque_number }}
                                        </span>
                                    @elseif($row['payment']->isCredit())
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 mt-0.5">
                                            ⏳ {{ __('safi.paid_via_credit') }}
                                        </span>
                                    @endif
                                @endif
                            </td>
                            <td class="px-2.5 py-3 whitespace-nowrap">
                                @if($row['sold_count'] > 0)
                                    <span class="font-bold text-slate-900">{{ format_money($row['sale_total']) }}</span>
                                    <span class="text-[10px] block font-bold {{ $row['profit'] >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                        ({{ $row['profit'] >= 0 ? '+' : '' }}{{ format_money($row['profit']) }})
                                    </span>
                                @else
                                    <span class="text-slate-400 font-normal">—</span>
                                @endif
                            </td>
                            <td class="px-2.5 py-3 text-xs text-slate-500 whitespace-nowrap">
                                <span class="font-bold text-slate-800 block text-xs leading-tight">{{ $row['date'] }}</span>
                                @if($row['time'])
                                    <span class="text-[10px] text-slate-400 font-semibold block leading-tight mt-0.5">{{ $row['time'] }}</span>
                                @endif
                            </td>
                            <!-- Dedicated Notes Column -->
                            <td class="px-2.5 py-3 text-xs text-slate-700 max-w-[150px]">
                                @if(!empty($row['notes']))
                                    <div class="p-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 font-medium text-[11px] leading-relaxed break-words" title="{{ $row['notes'] }}">
                                        {{ $row['notes'] }}
                                    </div>
                                @else
                                    <span class="text-slate-300 font-normal">—</span>
                                @endif
                            </td>
                            <td class="px-2.5 py-3 text-xs text-center whitespace-nowrap">
                                @if($row['in_stock_count'] > 0)
                                    <span class="inline-flex items-center font-bold text-[#66001F]" title="{{ __('safi.in_stock') }}">
                                        <span class="w-2 h-2 rounded-full bg-[#66001F] {{ app()->getLocale() === 'ar' ? 'ml-1.5' : 'mr-1.5' }}"></span>
                                        {{ $row['in_stock_count'] }}/{{ $row['piece_count'] }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center font-bold text-slate-500" title="{{ __('safi.sold') }}">
                                        <span class="w-2 h-2 rounded-full bg-slate-400 {{ app()->getLocale() === 'ar' ? 'ml-1.5' : 'mr-1.5' }}"></span>
                                        0/{{ $row['piece_count'] }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-2.5 py-3 text-center whitespace-nowrap">
                                <x-badge :status="$row['status']" />
                            </td>
                            <td class="px-2.5 py-3 text-center whitespace-nowrap">
                                <div class="flex flex-col items-center justify-center gap-1 py-0.5">
                                    <a href="{{ route('purchases.show', $row['id']) }}" class="w-full max-w-[115px] text-center px-2 py-1 bg-[#66001F] hover:bg-[#52001A] text-white rounded-lg text-[10.5px] font-bold shadow-sm transition whitespace-nowrap">
                                        {{ app()->getLocale() === 'ar' ? 'عرض الفاتورة' : 'View Invoice' }}
                                    </a>

                                    @if($row['first_unsold_id'])
                                        <a href="{{ route('sales.create', ['purchase_id' => $row['first_unsold_id']]) }}" class="w-full max-w-[115px] text-center rounded-lg text-[10.5px] font-bold shadow-sm transition whitespace-nowrap" style="background-color: #00c58a !important; color: #ffffff !important; border: 1px solid #00ad79 !important; padding: 3px 8px !important; display: block !important;">
                                            {{ __('safi.sell_this_piece') }}
                                        </a>
                                    @endif

                                    @if($row['status'] === \App\Enums\TransactionStatus::PENDING)
                                        <form method="POST" action="{{ route('purchases.done', $row['id']) }}" class="w-full max-w-[115px]">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="w-full text-center px-2 py-1 border border-emerald-600 text-emerald-700 hover:bg-emerald-50 rounded-lg text-[10.5px] font-bold transition whitespace-nowrap" title="{{ __('safi.mark_done') }}">
                                                {{ __('safi.mark_done') }}
                                            </button>
                                        </form>
                                    @endif

                                    <div class="flex items-center justify-center gap-1.5 mt-0.5">
                                        @if($row['piece_count'] === 1)
                                            <a href="{{ route('purchases.edit', $row['id']) }}" class="p-1 text-slate-400 hover:text-ocean-700 rounded hover:bg-slate-100 transition" title="{{ __('safi.edit') }}">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            </a>
                                        @endif

                                        <form method="POST" action="{{ route('purchases.destroy_invoice', $row['id']) }}" onsubmit="return confirm('{{ $row['piece_count'] > 1 ? 'حذف الفاتورة ' . $row['invoice_no'] . ' بالكامل (' . $row['piece_count'] . ' قطعة)؟' : ($row['sold_count'] > 0 ? __('safi.confirm_delete_sold_purchase') : __('safi.confirm_delete_msg')) }}')" class="inline-block">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1 text-slate-400 hover:text-rose-700 rounded hover:bg-slate-100 transition" title="{{ __('safi.delete') }}">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-6 py-8 text-center text-sm text-slate-500">
                                {{ __('safi.no_records') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($invoices->hasPages())
            <div class="px-6 py-4 border-t border-slate-200">
                {{ $invoices->links() }}
            </div>
        @endif
    </div>

    <style>
        .erp-dropdown-scroll::-webkit-scrollbar {
            width: 8px !important;
            height: 8px !important;
        }
        .erp-dropdown-scroll::-webkit-scrollbar-track {
            background: #F8F3E2 !important;
            border-radius: 6px !important;
        }
        .erp-dropdown-scroll::-webkit-scrollbar-thumb {
            background: #7F0A2B !important;
            border-radius: 6px !important;
        }
        .erp-dropdown-scroll::-webkit-scrollbar-thumb:hover {
            background: #66001F !important;
        }
    </style>
</x-app-layout>

