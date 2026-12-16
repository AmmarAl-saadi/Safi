<x-app-layout>
    <x-slot name="header">
        {{ __('safi.sales_title') }}
    </x-slot>

    <!-- Top Quick Add Bar & Collapsible Search -->
    <div class="mb-6 space-y-4" x-data="{
        showSearch: {{ ($search || $partyId || $status || $dateFrom || $dateTo) ? 'true' : 'false' }},
        purchases: {{ json_encode($availablePurchases->map(fn($p) => ['id' => $p->id, 'item' => $p->item, 'supplier_id' => $p->from_party_id, 'supplier_name' => $p->fromParty->name, 'cost' => (float)$p->price])) }},
        selectedPurchaseId: '{{ old('purchase_id') }}',
        supplierName: '',
        costPrice: 0,
        sellPrice: '{{ old('price') }}',
        customerQuery: '{{ old('to_party_name') }}',
        customerOpen: false,
        parties: {{ json_encode($parties->pluck('name')) }},
        payMethod: '{{ old('payment_method', 'cash') }}',
        payMethodOpen: false,
        onPurchaseChange() {
            const p = this.purchases.find(item => item.id == this.selectedPurchaseId);
            if (p) {
                this.supplierName = p.supplier_name;
                this.costPrice = p.cost;
            } else {
                this.supplierName = '';
                this.costPrice = 0;
            }
        },
        get profit() {
            if (!this.selectedPurchaseId || !this.sellPrice) return null;
            return (parseFloat(this.sellPrice) || 0) - this.costPrice;
        }
    }" x-init="onPurchaseChange()">
        <!-- Direct Quick Sale Entry Bar -->
        <div class="p-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>
                    <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider">
                        {{ app()->getLocale() === 'ar' ? 'تسجيل عملية بيع جديدة' : 'New Sale Entry' }}
                    </h3>
                </div>
                <div class="flex items-center gap-4">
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
                    <!-- زر البحث والتصفية الأنيق -->
                    <button type="button" @click="showSearch = !showSearch" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-xs font-bold text-slate-700 shadow-2xs transition cursor-pointer" :class="showSearch ? 'bg-slate-100 border-slate-300' : ''">
                        <svg class="w-3.5 h-3.5 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <span>{{ __('safi.search') }} / {{ __('safi.filter') }}</span>
                    </button>
                </div>
            </div>

            <form method="POST" action="{{ route('sales.store') }}" class="space-y-4">
                @csrf
                <!-- الصف الأول: تحديد القطعة والأطراف -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <!-- 1. القطعة من المخزن -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            {{ __('safi.purchase_item') }} <span class="text-rose-500">*</span>
                        </label>
                        <select name="purchase_id" x-model="selectedPurchaseId" @change="onPurchaseChange()" required class="w-full text-xs rounded-xl border-slate-300 focus:border-[#0b5497] focus:ring-[#0b5497] shadow-2xs font-semibold py-2">
                            <option value="">-- اختر القطعة من المخزن --</option>
                            @foreach($availablePurchases as $p)
                                <option value="{{ $p->id }}" {{ old('purchase_id') == $p->id ? 'selected' : '' }}>
                                    {{ $p->item }} (تكلفة: {{ format_money($p->price) }})
                                </option>
                            @endforeach
                        </select>
                        @error('purchase_id') <p class="text-[10px] text-rose-600 font-bold mt-0.5">{{ $message }}</p> @enderror
                    </div>

                    <!-- 2. المورد (المشتَرى منه) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            {{ app()->getLocale() === 'ar' ? 'المورد (المشتَرى منه)' : 'Supplier' }}
                        </label>
                        <input type="text" readonly :value="supplierName || 'يحدد تلقائياً عند اختيار القطعة'" class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 text-slate-600 font-semibold shadow-2xs cursor-not-allowed py-2" />
                    </div>

                    <!-- 3. العميل (المباع إليه) -->
                    <div class="relative" @click.away="customerOpen = false">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            {{ app()->getLocale() === 'ar' ? 'العميل (المباع إليه)' : 'Customer' }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="to_party_name" x-model="customerQuery" @focus="customerOpen = true" @input="customerOpen = true" required placeholder="اكتب أو اختر اسم العميل..." autocomplete="off" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#0b5497] focus:ring-[#0b5497] shadow-2xs font-semibold py-2" />
                        
                        <div x-show="customerOpen && parties.filter(p => p.toLowerCase().includes(customerQuery.toLowerCase())).length > 0" class="absolute z-50 w-full mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-48 overflow-y-auto custom-scroll-menu" style="display: none;">
                            <template x-for="name in parties.filter(p => p.toLowerCase().includes(customerQuery.toLowerCase()))" :key="name">
                                <div @click="customerQuery = name; customerOpen = false" class="px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-blue-50 hover:text-[#0b5497] cursor-pointer transition flex items-center justify-between border-b border-slate-50 last:border-0">
                                    <span x-text="name"></span>
                                    <span class="text-[10px] text-slate-400">عميل</span>
                                </div>
                            </template>
                        </div>
                        @error('to_party_name') <p class="text-[10px] text-rose-600 font-bold mt-0.5">{{ $message }}</p> @enderror
                    </div>
                </div>

                <!-- الصف الثاني: الأسعار، طريقة الدفع، والربح، وزر الحفظ -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end pt-1">
                    <!-- 4. سعر بيع القطعة -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            {{ __('safi.sale_price') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" step="0.001" name="price" x-model="sellPrice" required placeholder="0.000" value="{{ old('price') }}" class="quick-input-cell font-bold text-emerald-700" />
                        @error('price') <p class="text-[10px] text-rose-600 font-bold mt-0.5">{{ $message }}</p> @enderror
                    </div>

                    <!-- 5. طريقة الدفع -->
                    <div class="relative" @click.away="payMethodOpen = false">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            {{ __('safi.payment_method') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="hidden" name="payment_method" :value="payMethod" />
                        
                        <!-- الزر الحقيقي للقائمة المنسدلة بتطابق تام في المقاس والتصميم -->
                        <button type="button" @click="payMethodOpen = !payMethodOpen" class="quick-input-cell justify-between cursor-pointer transition">
                            <span class="flex items-center gap-1.5" :class="payMethod === 'credit' ? 'text-amber-800' : (payMethod === 'cliq' ? 'text-purple-800' : (payMethod === 'cheque' ? 'text-blue-800' : 'text-slate-800'))">
                                <span x-show="payMethod === 'cash'">💵 {{ __('safi.cash') }} (للصندوق)</span>
                                <span x-show="payMethod === 'cliq'">⚡ {{ __('safi.cliq') }} (للصندوق)</span>
                                <span x-show="payMethod === 'cheque'">📝 {{ __('safi.cheque') }} (شيك للصندوق)</span>
                                <span x-show="payMethod === 'credit'">⏳ {{ __('safi.credit') }} (حساب مستقل / ذمم)</span>
                            </span>
                            <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200" :class="payMethodOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <!-- قائمة الخيارات المنسدلة المخصصة -->
                        <div x-show="payMethodOpen" x-transition class="absolute z-50 w-full mt-1 bg-white border border-slate-200 rounded-xl shadow-lg overflow-hidden py-1" style="display: none;">
                            <div @click="payMethod = 'cash'; payMethodOpen = false" class="px-3 py-2.5 text-xs font-bold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800 cursor-pointer flex items-center justify-between border-b border-slate-50">
                                <span>💵 {{ __('safi.cash') }} (للصندوق)</span>
                                <span x-show="payMethod === 'cash'" class="text-emerald-700">✓</span>
                            </div>
                            <div @click="payMethod = 'cliq'; payMethodOpen = false" class="px-3 py-2.5 text-xs font-bold text-purple-800 hover:bg-purple-50 cursor-pointer flex items-center justify-between border-b border-slate-50">
                                <span>⚡ {{ __('safi.cliq') }} (للصندوق)</span>
                                <span x-show="payMethod === 'cliq'" class="text-purple-700">✓</span>
                            </div>
                            <div @click="payMethod = 'cheque'; payMethodOpen = false" class="px-3 py-2.5 text-xs font-bold text-blue-800 hover:bg-blue-50 cursor-pointer flex items-center justify-between border-b border-slate-50">
                                <span>📝 {{ __('safi.cheque') }} (شيك للصندوق)</span>
                                <span x-show="payMethod === 'cheque'" class="text-blue-700">✓</span>
                            </div>
                            <div @click="payMethod = 'credit'; payMethodOpen = false" class="px-3 py-2.5 text-xs font-bold text-amber-800 hover:bg-amber-50 cursor-pointer flex items-center justify-between">
                                <span>⏳ {{ __('safi.credit') }} (حساب مستقل / ذمم)</span>
                                <span x-show="payMethod === 'credit'" class="text-amber-700">✓</span>
                            </div>
                        </div>
                    </div>

                    <!-- 6. الربح المتوقع بتطابق تام في المقاس والتصميم -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            {{ __('safi.piece_profit') }}
                        </label>
                        <input type="text" readonly :value="profit !== null ? profit.toFixed(3) + ' د.أ' : '0.000 د.أ'" class="quick-input-cell cursor-default" :class="profit >= 0 ? 'text-emerald-700' : 'text-rose-600'" />
                    </div>

                    <!-- 7. زر حفظ عملية البيع بتطابق تام في المقاس -->
                    <div>
                        <button type="submit" class="quick-btn-cell safi-btn-sale shadow-sm transition">
                            <svg class="w-4 h-4 shrink-0 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                            </svg>
                            <span class="text-white">{{ app()->getLocale() === 'ar' ? 'حفظ عملية البيع' : 'Save Sale' }}</span>
                        </button>
                    </div>
                </div>

                <!-- حقول إضافية عند اختيار شيك -->
                <div x-show="payMethod === 'cheque'" class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3 bg-blue-50/70 border border-blue-200/80 rounded-xl" style="display: none;">
                    <div>
                        <label class="block text-[10px] font-bold text-[#0b5497] mb-1">{{ __('safi.cheque_number') }}</label>
                        <input type="text" name="cheque_number" value="{{ old('cheque_number') }}" placeholder="رقم الشيك المقبوض..." class="w-full text-xs rounded-xl border-slate-300 bg-white" />
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-[#0b5497] mb-1">{{ __('safi.cheque_due_date') }}</label>
                        <input type="date" name="cheque_due_date" value="{{ old('cheque_due_date', date('Y-m-d')) }}" class="w-full text-xs rounded-xl border-slate-300 bg-white" />
                    </div>
                </div>

                <!-- تنبيه ذكي عند اختيار ذمم / آجل Credit -->
                <div x-show="payMethod === 'credit'" class="p-2.5 px-3.5 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-800 font-semibold flex items-center justify-between" style="display: none;">
                    <span>ℹ️ <strong>حساب الذمم والآجل (Credit):</strong> لن يتم إيداع هذا المبلغ في كاش الصندوق فوراً، بل سيتم تسجيله كذمة مستحقة على العميل لصالح الشركة بشكل مستقل.</span>
                </div>
            </form>
        </div>

        <!-- Collapsible Filter Bar -->
        <form x-show="showSearch" x-transition method="GET" action="{{ route('sales.index') }}" class="p-4 bg-slate-50 rounded-2xl border border-slate-200/80 shadow-2xs grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 gap-3 items-end" style="display: none;">
            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">{{ __('safi.search') }}</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="{{ __('safi.purchase_item') }}..." class="w-full text-xs rounded-xl border-slate-300 bg-white focus:border-[#0b5497] focus:ring-[#0b5497]" />
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">{{ __('safi.customer') }}</label>
                <select name="to_party_id" class="w-full text-xs rounded-xl border-slate-300 bg-white focus:border-[#0b5497] focus:ring-[#0b5497]">
                    <option value="">{{ __('safi.all') }}</option>
                    @foreach($parties as $p)
                        <option value="{{ $p->id }}" {{ $partyId == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">{{ __('safi.status') }}</label>
                <select name="status" class="w-full text-xs rounded-xl border-slate-300 bg-white focus:border-[#0b5497] focus:ring-[#0b5497]">
                    <option value="">{{ __('safi.all') }}</option>
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>{{ __('safi.status_pending') }}</option>
                    <option value="done" {{ $status === 'done' ? 'selected' : '' }}>{{ __('safi.status_done') }}</option>
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">{{ __('safi.date_from') }}</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full text-xs rounded-xl border-slate-300 bg-white focus:border-[#0b5497] focus:ring-[#0b5497]" />
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">{{ __('safi.date_to') }}</label>
                <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full text-xs rounded-xl border-slate-300 bg-white focus:border-[#0b5497] focus:ring-[#0b5497]" />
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
                                <a href="{{ route('parties.show', $s->toParty) }}" class="hover:text-[#0b5497] hover:underline">
                                    {{ $s->toParty->name }}
                                </a>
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
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200 mt-0.5" title="رقم الشيك: {{ $s->treasuryTransaction->cheque_number }}">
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
                                    <a href="{{ route('sales.edit', $s) }}" class="p-1.5 text-slate-400 hover:text-blue-700 rounded-lg hover:bg-slate-100 transition" title="{{ __('safi.edit') }}">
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
</x-app-layout>

