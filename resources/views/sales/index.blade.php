<x-app-layout>
    <x-slot name="header">
        {{ __('safi.sales_title') }}
    </x-slot>

    <!-- Top Exact ERP Invoice Form & Collapsible Search -->
    <div class="mb-6 space-y-4" x-data="{
        showSearch: {{ ($search || $partyId || $status || $dateFrom || $dateTo) ? 'true' : 'false' }},
        availablePurchases: {{ json_encode($availablePurchases->map(fn($p) => [
            'id' => $p->id,
            'item' => $p->item,
            'label' => $p->item . (($p->piece_total ?? 0) ? ' — ' . __('safi.piece') . ' ' . $p->piece_position . '/' . $p->piece_total . ($p->invoice ? ' (' . __('safi.invoice') . ' ' . $p->invoice->invoice_no . ')' : '') : ''),
            'supplier_name' => $p->fromParty->name,
            'cost' => (float) $p->price,
        ])) }},
        customerQuery: '{{ old('to_party_name') }}',
        customerOpen: false,
        parties: {{ json_encode($parties->pluck('name')) }},
        payMethod: '{{ old('payment_method', 'cash') }}',
        shipping: 0,
        extraDiscount: 0,
        rows: [
            { purchase_id: '', item: '', description: '', quantity: '', rate: '', taxPercent: '', discount: '' }
        ],
        addRow() {
            this.rows.push({ purchase_id: '', item: '', description: '', quantity: '', rate: '', taxPercent: '', discount: '' });
        },
        removeRow(index) {
            if (this.rows.length > 1) {
                this.rows.splice(index, 1);
            }
        },
        onRowSelectChange(index) {
            const row = this.rows[index];
            const p = this.availablePurchases.find(item => item.id == row.purchase_id);
            if (p) {
                row.item = p.item;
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
    }">
        <!-- Search & Filter Toggle Bar -->
        <div class="flex items-center justify-between px-1">
            <div class="flex items-center gap-4 text-xs font-bold text-slate-500">
                <div>
                    <span>{{ __('safi.total_sales') }}:</span>
                    <span class="text-slate-900 font-extrabold text-sm">{{ format_money($totalSales) }}</span>
                </div>
                <div>
                    <span>{{ __('safi.gross_profit') }}:</span>
                    <span class="font-extrabold text-sm {{ $totalProfit >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                        {{ format_money($totalProfit) }}
                    </span>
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
            <form id="sale-invoice-form" method="POST" action="{{ route('sales.bulk_store') }}" class="space-y-6">
                @csrf

                <!-- Bill To Section (Customer Info) -->
                <div class="space-y-3.5 max-w-xl">
                    <div class="flex items-center gap-3">
                        <span class="text-sm font-bold text-slate-700">{{ app()->getLocale() === 'ar' ? 'بيانات العميل (فاتورة البيع)' : 'Bill To' }}</span>
                        <a href="{{ route('parties.create') }}" class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold text-white bg-[#7F0A2B] hover:bg-[#66001F] transition shadow-xs">
                            <span>+</span>
                            <span>{{ app()->getLocale() === 'ar' ? 'إضافة عميل جديد' : 'Add Client' }}</span>
                        </a>
                    </div>

                    <!-- Search Client -->
                    <div class="relative" @click.away="customerOpen = false">
                        <label class="block text-xs font-bold text-slate-600 mb-1">
                            {{ app()->getLocale() === 'ar' ? 'اسم العميل (المباع إليه)' : 'Search Client' }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="to_party_name" x-model="customerQuery" @focus="customerOpen = true" @input="customerOpen = true" required placeholder="{{ app()->getLocale() === 'ar' ? 'اكتب اسم العميل للبحث أو الاختيار...' : 'Enter Customer Name or Mobile Number to search' }}" autocomplete="off" class="w-full text-xs rounded-lg border-slate-300 focus:border-[#7F0A2B] focus:ring-[#7F0A2B] shadow-2xs py-2 px-3 text-slate-800 font-semibold" />
                        
                        <div x-show="customerOpen && parties.filter(p => p.toLowerCase().includes(customerQuery.toLowerCase())).length > 0" class="absolute z-50 w-full mt-1 bg-white border border-slate-200 rounded-lg shadow-xl custom-scroll-menu" style="display: none; max-height: 220px; overflow-y: scroll !important; padding: 4px; box-sizing: border-box;">
                            <template x-for="name in parties.filter(p => p.toLowerCase().includes(customerQuery.toLowerCase()))" :key="name">
                                <div @click="customerQuery = name; customerOpen = false" class="custom-scroll-item px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-ocean-50 hover:text-[#66001F] cursor-pointer transition border-b border-slate-50 last:border-0 flex items-center justify-between">
                                    <span x-text="name"></span>
                                    <span class="text-[10px] text-slate-400">{{ app()->getLocale() === 'ar' ? 'عميل' : 'Customer' }}</span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- ERP Items Table (Exact Cyan Header & Column Layout) -->
                <div class="border border-slate-300 rounded-xl overflow-hidden shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="w-full text-start text-xs border-collapse">
                            <thead>
                                <tr style="background-color: #7F0A2B !important;" class="text-white font-black text-center text-xs">
                                    <th style="background-color: #7F0A2B !important; color: #ffffff !important; padding: 10px 12px !important;" class="text-start font-black border-r rtl:border-l rtl:border-r-0 border-white/20 min-w-[320px]">
                                        {{ app()->getLocale() === 'ar' ? 'اختيار القطعة من المخزن' : 'Item Name' }}
                                    </th>
                                    <th style="background-color: #7F0A2B !important; color: #ffffff !important; padding: 10px 8px !important;" class="font-black border-r rtl:border-l rtl:border-r-0 border-white/20 w-24">
                                        {{ app()->getLocale() === 'ar' ? 'الكمية' : 'Quantity' }}
                                    </th>
                                    <th style="background-color: #7F0A2B !important; color: #ffffff !important; padding: 10px 8px !important;" class="font-black border-r rtl:border-l rtl:border-r-0 border-white/20 w-32">
                                        {{ app()->getLocale() === 'ar' ? 'سعر البيع' : 'Sale Rate' }}
                                    </th>
                                    <th style="background-color: #7F0A2B !important; color: #ffffff !important; padding: 10px 8px !important;" class="font-black border-r rtl:border-l rtl:border-r-0 border-white/20 w-24">
                                        {{ app()->getLocale() === 'ar' ? 'الضريبة (%)' : 'Tax(%)' }}
                                    </th>
                                    <th style="background-color: #7F0A2B !important; color: #ffffff !important; padding: 10px 8px !important;" class="font-black border-r rtl:border-l rtl:border-r-0 border-white/20 w-28">
                                        {{ app()->getLocale() === 'ar' ? 'الضريبة' : 'Tax' }}
                                    </th>
                                    <th style="background-color: #7F0A2B !important; color: #ffffff !important; padding: 10px 8px !important;" class="font-black border-r rtl:border-l rtl:border-r-0 border-white/20 w-32">
                                        {{ app()->getLocale() === 'ar' ? 'الخصم' : 'Discount' }}
                                    </th>
                                    <th style="background-color: #7F0A2B !important; color: #ffffff !important; padding: 10px 8px !important;" class="font-black border-r rtl:border-l rtl:border-r-0 border-white/20 w-32">
                                        {{ app()->getLocale() === 'ar' ? 'المجموع' : 'Amount' }}
                                    </th>
                                    <th style="background-color: #7F0A2B !important; color: #ffffff !important; padding: 10px 8px !important;" class="font-black w-16">
                                        {{ app()->getLocale() === 'ar' ? 'إجراء' : 'Action' }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white">
                                <template x-for="(row, index) in rows" :key="index">
                                    <tr class="hover:bg-ocean-50/20 transition">
                                        <!-- Item Select from stock & Discreet Compact Description Sub-row -->
                                        <td class="p-2.5 align-top">
                                            <div class="rounded-lg border border-slate-300 focus-within:border-[#7F0A2B] focus-within:ring-1 focus-within:ring-[#7F0A2B]/30 bg-white shadow-2xs overflow-hidden transition" style="border: 1px solid #D8CBB4 !important; border-radius: 8px !important;">
                                                <select :name="'items[' + index + '][purchase_id]'" x-model="row.purchase_id" @change="onRowSelectChange(index)" required style="border: none !important; box-shadow: none !important; min-width: 100% !important; width: 100% !important; padding: 7px 10px !important; font-size: 13px !important; font-weight: 700 !important; background: transparent !important; margin: 0 !important; border-radius: 0 !important; outline: none !important; color: #3D0012 !important;">
                                                    <option value="">-- {{ app()->getLocale() === 'ar' ? 'اختر القطعة من المخزن' : 'Select Item from Warehouse' }} --</option>
                                                    <template x-for="p in availablePurchases" :key="p.id">
                                                        <option :value="p.id" x-text="p.label + ' (تكلفة: ' + p.cost.toFixed(3) + ' JOD | مورد: ' + p.supplier_name + ')'"></option>
                                                    </template>
                                                </select>
                                                <div style="border-top: 1px dashed #E9E0CE !important; background-color: #FEFCEF !important; padding: 3px 10px !important;">
                                                    <input type="text" :name="'items[' + index + '][description]'" x-model="row.description" placeholder="{{ app()->getLocale() === 'ar' ? 'وصف أو ملاحظة على البيع (اختياري)...' : 'Sale notes / description (Optional)' }}" style="border: none !important; box-shadow: none !important; min-width: 0 !important; width: 100% !important; padding: 2px 0 !important; font-size: 10.5px !important; color: #7D6B71 !important; background: transparent !important; margin: 0 !important; border-radius: 0 !important; outline: none !important;" />
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Quantity -->
                                        <td class="p-3 align-top text-center">
                                            <input type="number" min="1" step="1" :name="'items[' + index + '][quantity]'" x-model="row.quantity" placeholder="1" class="w-full text-xs text-center rounded-lg border-slate-300 py-2.5 px-1 font-bold text-slate-800 focus:border-[#7F0A2B] focus:ring-2 focus:ring-[#7F0A2B]/20 shadow-2xs" />
                                        </td>

                                        <!-- Rate -->
                                        <td class="p-3 align-top text-center">
                                            <input type="number" step="0.001" min="0" :name="'items[' + index + '][price]'" x-model="row.rate" required placeholder="0.000" class="w-full text-xs text-center rounded-lg border-slate-300 py-2.5 px-1 font-bold text-emerald-700 focus:border-[#7F0A2B] focus:ring-2 focus:ring-[#7F0A2B]/20 shadow-2xs" />
                                        </td>

                                        <!-- Tax(%) -->
                                        <td class="p-3 align-top text-center">
                                            <input type="number" step="0.1" min="0" :name="'items[' + index + '][tax_percent]'" x-model="row.taxPercent" placeholder="0" class="w-full text-xs text-center rounded-lg border-slate-300 py-2.5 px-1 font-semibold text-slate-700 focus:border-[#7F0A2B] focus:ring-2 focus:ring-[#7F0A2B]/20 shadow-2xs" />
                                        </td>

                                        <!-- Tax (Calculated Value) -->
                                        <td class="p-3 align-top text-center pt-5 font-bold text-slate-700">
                                            <span x-text="rowTax(row).toFixed(3)">0.000</span>
                                        </td>

                                        <!-- Discount -->
                                        <td class="p-3 align-top text-center">
                                            <div class="relative">
                                                <input type="number" step="0.001" min="0" :name="'items[' + index + '][discount]'" x-model="row.discount" placeholder="0" class="w-full text-xs text-center rounded-lg border-slate-300 py-2.5 px-1 ltr:pr-6 rtl:pl-6 font-semibold text-slate-700 focus:border-[#7F0A2B] focus:ring-2 focus:ring-[#7F0A2B]/20 shadow-2xs" />
                                                <span class="absolute ltr:right-2 rtl:left-2 top-2.5 text-[10px] text-slate-400 font-black">JD</span>
                                            </div>
                                        </td>

                                        <!-- Amount -->
                                        <td class="p-3 align-top text-center pt-5 font-black text-slate-900 text-sm">
                                            <span x-text="rowAmount(row).toFixed(3)">0.000</span>
                                        </td>

                                        <!-- Action (Delete Row) -->
                                        <td class="p-3 align-top text-center pt-4">
                                            <button type="button" @click="removeRow(index)" :disabled="rows.length === 1" class="p-1.5 rounded-lg text-rose-500 hover:text-white hover:bg-rose-600 disabled:opacity-20 disabled:hover:bg-transparent disabled:hover:text-rose-500 disabled:cursor-not-allowed transition" title="{{ app()->getLocale() === 'ar' ? 'حذف السطر' : 'Remove Row' }}">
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
                                <option value="cash">💵 {{ __('safi.cash') }} (للصندوق)</option>
                                <option value="cliq">⚡ {{ __('safi.cliq') }} (للصندوق)</option>
                                <option value="cheque">📝 {{ __('safi.cheque') }} (شيك للصندوق)</option>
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

        <!-- Collapsible Filter Bar -->
        <form x-show="showSearch" x-transition method="GET" action="{{ route('sales.index') }}" class="p-4 bg-slate-50 rounded-2xl border border-slate-200/80 shadow-2xs grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 gap-3 items-end" style="display: none;">
            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">{{ __('safi.search') }}</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="{{ __('safi.purchase_item') }}..." class="w-full text-xs rounded-xl border-slate-300 bg-white focus:border-[#66001F] focus:ring-[#66001F]" />
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">{{ __('safi.customer') }}</label>
                <select name="to_party_id" class="w-full text-xs rounded-xl border-slate-300 bg-white focus:border-[#66001F] focus:ring-[#66001F]">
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
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">{{ __('safi.date_from') }}</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full text-xs rounded-xl border-slate-300 bg-white focus:border-[#66001F] focus:ring-[#66001F]" />
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">{{ __('safi.date_to') }}</label>
                <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full text-xs rounded-xl border-slate-300 bg-white focus:border-[#66001F] focus:ring-[#66001F]" />
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-xl shadow-sm">
                    {{ __('safi.filter') }}
                </button>
                <a href="{{ route('sales.index') }}" class="px-3 py-2 text-xs text-slate-500 hover:text-slate-800 bg-white border border-slate-200 rounded-xl">
                    {{ __('safi.reset') }}
                </a>
            </div>
        </form>
    </div>

    <!-- Sales Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-start">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3.5 text-start w-10">#</th>
                        <th class="px-4 py-3.5 text-start">{{ __('safi.purchase_item') }}</th>
                        <th class="px-4 py-3.5 text-start">{{ __('safi.supplier') }}</th>
                        <th class="px-4 py-3.5 text-start">{{ __('safi.customer') }}</th>
                        <th class="px-4 py-3.5 text-start whitespace-nowrap">{{ __('safi.purchase_price') }}</th>
                        <th class="px-4 py-3.5 text-start whitespace-nowrap">{{ __('safi.sale_price') }}</th>
                        <th class="px-4 py-3.5 text-start whitespace-nowrap">{{ __('safi.piece_profit') }}</th>
                        <th class="px-4 py-3.5 text-start whitespace-nowrap">{{ __('safi.date') }}</th>
                        <th class="px-4 py-3.5 text-center whitespace-nowrap">{{ __('safi.status') }}</th>
                        <th class="px-4 py-3.5 text-end whitespace-nowrap">{{ __('safi.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($sales as $s)
                        @php
                            $profit = $s->profit;
                            $isLoss = $profit < 0;
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-4 py-3.5 text-xs text-slate-400">{{ $loop->iteration + ($sales->currentPage() - 1) * $sales->perPage() }}</td>
                            <td class="px-4 py-3.5 font-bold text-slate-900">
                                <span>{{ $s->purchase?->item ?? '-' }}</span>
                                @if($s->invoice_no)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-[10px] font-black text-slate-600 mt-1">
                                        {{ __('safi.invoice') }} {{ $s->invoice_no }}
                                    </span>
                                @endif
                                @if($isLoss)
                                    <span class="inline-flex items-center text-[10px] font-bold text-rose-600 block mt-0.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600 {{ app()->getLocale() === 'ar' ? 'ml-1' : 'mr-1' }}"></span>
                                        {{ __('safi.loss_warning') }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-slate-600">
                                {{ $s->purchase?->fromParty?->name ?? '-' }}
                            </td>
                            <td class="px-4 py-3.5 font-semibold text-slate-800">
                                @if($s->toParty)
                                    <a href="{{ route('parties.show', $s->toParty) }}" class="hover:text-[#66001F] hover:underline">
                                        {{ $s->toParty->name }}
                                    </a>
                                @else
                                    <span class="text-slate-400 font-normal">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-slate-500 whitespace-nowrap">{{ format_money($s->purchase?->price ?? 0) }}</td>
                            <td class="px-4 py-3.5 font-bold text-slate-900 whitespace-nowrap">
                                <div>{{ format_money($s->price) }}</div>
                                @if($s->treasuryTransaction)
                                    @if($s->treasuryTransaction->isCash())
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700 mt-0.5">
                                            💵 {{ __('safi.paid_via_cash') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-ocean-50 text-ocean-700 border border-ocean-200 mt-0.5" title="رقم الشيك: {{ $s->treasuryTransaction->cheque_number }}">
                                            📝 {{ __('safi.paid_via_cheque') }} #{{ $s->treasuryTransaction->cheque_number }}
                                        </span>
                                    @endif
                                @endif
                            </td>
                            <td class="px-4 py-3.5 font-bold whitespace-nowrap {{ $profit >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                {{ format_money($profit) }}
                            </td>
                            <td class="px-4 py-3.5 text-slate-500 whitespace-nowrap text-xs">
                                <span class="font-bold text-slate-800 block text-xs leading-tight">{{ $s->date->format('Y-m-d') }}</span>
                                @if($s->created_at)
                                    <span class="text-[10px] text-slate-400 font-semibold block leading-tight mt-0.5">{{ $s->created_at->format('H:i') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <x-badge :status="$s->status" />
                                    @if($s->status === \App\Enums\TransactionStatus::PENDING)
                                        <form method="POST" action="{{ route('sales.done', $s) }}" class="inline-block">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="px-2 py-0.5 border border-emerald-600 text-emerald-700 hover:bg-emerald-50 rounded text-[11px] font-bold transition whitespace-nowrap" title="{{ __('safi.mark_done') }}">
                                                {{ __('safi.mark_done') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-end whitespace-nowrap">
                                <div class="inline-flex items-center gap-1 justify-end">
                                    <a href="{{ route('sales.edit', $s) }}" class="p-1.5 text-slate-400 hover:text-ocean-700 rounded-lg hover:bg-slate-100 transition" title="{{ __('safi.edit') }}">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </a>

                                    <form method="POST" action="{{ route('sales.destroy', $s) }}" onsubmit="return confirm('{{ __('safi.confirm_delete_msg') }}')" class="inline-block">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-700 rounded-lg hover:bg-slate-100 transition" title="{{ __('safi.delete') }}">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-6 py-8 text-center text-sm text-slate-500">
                                {{ __('safi.no_records') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($sales->hasPages())
            <div class="px-6 py-4 border-t border-slate-200">
                {{ $sales->links() }}
            </div>
        @endif
    </div>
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

