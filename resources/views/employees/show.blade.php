<x-app-layout>
    <x-slot name="header">
        {{ __('الملف المالي للموظف') }}: {{ $employee->name }}
    </x-slot>

    <!-- Employee Profile Banner & Quick Stats -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mb-6">
        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4 pb-6 border-b border-slate-100">
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-xl font-black text-slate-900">{{ $employee->name }}</h1>
                    <span class="text-xs font-bold text-slate-500">
                        ({{ $employee->status === 'active' ? __('على رأس عمله') : ($employee->status === 'on_leave' ? __('في إجازة') : __('متوقف')) }})
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-4 text-xs text-slate-500 font-medium mt-1">
                    <span>{{ __('المسمى الوظيفي:') }} {{ $employee->job_title ?: '—' }}</span>
                    <span>{{ __('الهاتف:') }} {{ $employee->phone ?: '—' }}</span>
                    <span>{{ __('تاريخ التعيين:') }} {{ $employee->hire_date ? $employee->hire_date->format('Y-m-d') : '—' }}</span>
                </div>
            </div>

            <div class="flex items-center gap-2 self-stretch md:self-auto">
                <a href="{{ route('employees.edit', $employee) }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                    {{ __('تعديل البيانات') }}
                </a>
                <a href="{{ route('employees.index') }}" class="px-4 py-2 border border-slate-200 text-slate-600 text-xs font-bold rounded-xl hover:bg-slate-50 transition">
                    {{ __('قائمة الموظفين') }}
                </a>
            </div>
        </div>

        <!-- 4 Financial KPI Tiles for this Employee -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6">
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">{{ __('الراتب الأساسي الشهري') }}</span>
                <span class="text-lg font-black text-slate-900 mt-1 block tabular-nums">{{ format_money($employee->salary) }}</span>
            </div>

            <div class="p-4 rounded-xl bg-ocean-50/60 border border-ocean-100">
                <span class="text-[11px] font-bold text-[#66001F] uppercase tracking-wider block">{{ __('إجمالي الرواتب المصروفة') }}</span>
                <span class="text-lg font-black text-[#66001F] mt-1 block tabular-nums">{{ format_money($totalSalaries) }}</span>
            </div>

            <div class="p-4 rounded-xl bg-amber-50/60 border border-amber-100">
                <span class="text-[11px] font-bold text-amber-700 uppercase tracking-wider block">{{ __('إجمالي السلف الممنوحة') }}</span>
                <span class="text-lg font-black text-amber-700 mt-1 block tabular-nums">{{ format_money($totalAdvances) }}</span>
            </div>

            <div class="p-4 rounded-xl bg-emerald-50/60 border border-emerald-100">
                <span class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider block">{{ __('المكافآت والحوافز') }}</span>
                <span class="text-lg font-black text-emerald-700 mt-1 block tabular-nums">+{{ format_money($totalBonuses) }}</span>
            </div>
        </div>
    </div>

    <!-- Record New Transaction Form (Salary / Advance / Bonus / Deduction) -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mb-6">
        <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
            <div>
                <h3 class="text-sm font-black text-slate-900">{{ __('تسجيل صرف راتب أو سلفة مالية') }}</h3>
                <p class="text-xs text-slate-400 mt-0.5">{{ __('يتم تسجيل الحركة تلقائياً ضمن مصاريف المؤسسة وخصمها من الصندوق النقدي.') }}</p>
            </div>
            <span class="text-[11px] font-bold px-3 py-1 bg-slate-100 text-slate-700 rounded-lg">
                {{ __('مرتبط بالصندوق والمصاريف') }}
            </span>
        </div>

        <form method="POST" action="{{ route('employees.transaction.store', $employee) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end text-xs font-bold text-slate-700">
            @csrf

            <div>
                <label class="block mb-1">{{ __('نوع العملية') }}</label>
                <select name="type" required class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]">
                    <option value="salary">{{ __('صرف راتب شهري') }}</option>
                    <option value="advance">{{ __('سلفة مالية') }}</option>
                    <option value="bonus">{{ __('مكافأة / حافز') }}</option>
                    <option value="deduction">{{ __('خصم إداري') }}</option>
                </select>
            </div>

            <div>
                <label class="block mb-1">{{ __('المبلغ (JOD)') }}</label>
                <input type="number" step="0.001" name="amount" value="{{ $employee->salary }}" required placeholder="0.000" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F] font-bold text-slate-900" />
            </div>

            <div>
                <label class="block mb-1">{{ __('طريقة الدفع') }}</label>
                <select name="payment_method" required class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]">
                    <option value="cash">{{ __('نقداً (كاش من الصندوق)') }}</option>
                    <option value="cliq">CliQ</option>
                    <option value="cheque">{{ __('شيك بنكي') }}</option>
                    <option value="bank">{{ __('تحويل بنكي') }}</option>
                </select>
            </div>

            <div>
                <label class="block mb-1">{{ __('التاريخ') }}</label>
                <input type="date" name="date" value="{{ date('Y-m-d') }}" required class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]" />
            </div>

            <div>
                <button type="submit" class="w-full py-2.5 px-4 bg-[#66001F] hover:bg-[#52001A] text-white rounded-xl font-bold transition shadow-sm">
                    {{ __('تأكيد الصرف') }}
                </button>
            </div>

            <div class="sm:col-span-2 lg:col-span-5">
                <input type="text" name="notes" placeholder="{{ __('ملاحظات حول العملية (اختياري، مثلاً: راتب شهر نوفمبر)...') }}" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F] font-normal" />
            </div>
        </form>
    </div>

    <!-- History of Financial Movements Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-black text-slate-900">{{ __('سجل الحركات المالية') }}</h3>
            <span class="text-xs text-slate-400 font-semibold">{{ $transactions->total() }} {{ __('حركة') }}</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
                <thead>
                    <tr class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                        <th class="p-3.5">#</th>
                        <th class="p-3.5">{{ __('التاريخ') }}</th>
                        <th class="p-3.5">{{ __('نوع العملية') }}</th>
                        <th class="p-3.5">{{ __('المبلغ') }}</th>
                        <th class="p-3.5">{{ __('طريقة الدفع') }}</th>
                        <th class="p-3.5">{{ __('حالة القيد المالي') }}</th>
                        <th class="p-3.5">{{ __('ملاحظات') }}</th>
                        <th class="p-3.5 text-center">{{ __('الإجراءات') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($transactions as $t)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="p-3.5 text-slate-400 font-bold">{{ $t->id }}</td>
                            <td class="p-3.5 font-bold tabular-nums">{{ $t->date->format('Y-m-d') }}</td>
                            <td class="p-3.5 font-bold text-slate-800">
                                @if($t->type === 'salary')
                                    {{ __('راتب شهري') }}
                                @elseif($t->type === 'advance')
                                    {{ __('سلفة مالية') }}
                                @elseif($t->type === 'bonus')
                                    {{ __('مكافأة / حافز') }}
                                @else
                                    {{ __('خصم إداري') }}
                                @endif
                            </td>
                            <td class="p-3.5 font-black text-slate-900 tabular-nums">{{ format_money($t->amount) }}</td>
                            <td class="p-3.5 font-medium">
                                @if($t->payment_method === 'cash') {{ __('نقداً (كاش)') }}
                                @elseif($t->payment_method === 'cliq') CliQ
                                @elseif($t->payment_method === 'cheque') {{ __('شيك') }}
                                @else {{ __('تحويل بنكي') }}
                                @endif
                            </td>
                            <td class="p-3.5 text-[11px] font-medium text-slate-500">
                                @if($t->treasury_transaction_id)
                                    {{ __('مخصوم من الصندوق والمصاريف') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="p-3.5 text-slate-600 font-normal">{{ $t->notes ?: '—' }}</td>
                            <td class="p-3.5 text-center">
                                <form method="POST" action="{{ route('employees.transaction.destroy', $t) }}" onsubmit="return confirm('هل تريد بالتأكيد حذف هذه الحركة واسترجاع المبلغ؟');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2 py-0.5 text-rose-600 hover:text-white hover:bg-rose-600 border border-rose-200 font-bold rounded text-[11px] transition">
                                        {{ __('حذف') }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-8 text-center text-slate-400 font-medium">
                                {{ __('لا توجد حركات رواتب أو سلف مسجلة لهذا الموظف بعد.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transactions->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
