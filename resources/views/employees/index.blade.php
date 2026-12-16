<x-app-layout>
    <x-slot name="header">
        {{ __('إدارة شؤون الموظفين') }}
    </x-slot>

    <!-- Top KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="p-5 bg-white rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
            <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">{{ __('إجمالي الموظفين') }}</p>
            <h3 class="text-2xl font-black text-slate-800 mt-2">{{ $totalEmployeesCount }}</h3>
            <span class="text-[11px] text-emerald-600 font-semibold mt-1">{{ $activeEmployeesCount }} {{ __('على رأس عملهم') }}</span>
        </div>

        <div class="p-5 bg-white rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
            <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">{{ __('مجموع الرواتب الشهرية') }}</p>
            <h3 class="text-2xl font-black text-slate-800 mt-2 tabular-nums">{{ format_money($totalMonthlySalaries) }}</h3>
            <span class="text-[11px] text-slate-400 font-medium mt-1">{{ __('الالتزام الشهري الأساسي') }}</span>
        </div>

        <div class="p-5 bg-white rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
            <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">{{ __('المدفوع هذا الشهر') }}</p>
            <h3 class="text-2xl font-black text-rose-600 mt-2 tabular-nums">{{ format_money($thisMonthPaid) }}</h3>
            <span class="text-[11px] text-slate-400 font-medium mt-1">{{ __('رواتب وسلف ومكافآت') }}</span>
        </div>

        <div class="p-5 bg-white rounded-2xl border border-slate-200 shadow-sm flex items-center justify-center">
            <a href="{{ route('employees.create') }}" class="w-full h-full flex items-center justify-center p-3 rounded-xl bg-[#0b5497] hover:bg-[#073b6b] text-white font-bold transition shadow-sm text-center">
                <span>{{ __('إضافة موظف جديد') }}</span>
            </a>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="p-4 bg-white rounded-2xl border border-slate-200 shadow-sm mb-6 flex flex-col md:flex-row items-center justify-between gap-4">
        <form method="GET" action="{{ route('employees.index') }}" class="flex flex-wrap items-center gap-3 w-full md:w-auto">
            <input type="text" name="search" value="{{ $search }}" placeholder="{{ __('بحث بالاسم، المسمى، أو الهاتف...') }}" class="text-xs rounded-xl border-slate-300 focus:border-[#0b5497] focus:ring-[#0b5497] w-64 shadow-sm" />
            <select name="status" onchange="this.form.submit()" class="text-xs rounded-xl border-slate-300 focus:border-[#0b5497] focus:ring-[#0b5497] shadow-sm">
                <option value="">{{ __('جميع الحالات') }}</option>
                <option value="active" {{ $status === 'active' ? 'selected' : '' }}>{{ __('على رأس عمله') }}</option>
                <option value="on_leave" {{ $status === 'on_leave' ? 'selected' : '' }}>{{ __('في إجازة') }}</option>
                <option value="terminated" {{ $status === 'terminated' ? 'selected' : '' }}>{{ __('منتهي العقد / متوقف') }}</option>
            </select>
            <button type="submit" class="px-4 py-2 bg-[#0b5497] text-white rounded-xl text-xs font-bold hover:bg-[#073b6b] transition shadow-sm">
                {{ __('بحث') }}
            </button>
            @if($search || $status)
                <a href="{{ route('employees.index') }}" class="text-xs text-slate-500 hover:text-slate-800 font-bold underline">
                    {{ __('إعادة تعيين') }}
                </a>
            @endif
        </form>
    </div>

    <!-- Employees List Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
                <thead>
                    <tr class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                        <th class="p-3.5">#</th>
                        <th class="p-3.5">{{ __('اسم الموظف') }}</th>
                        <th class="p-3.5">{{ __('المسمى الوظيفي') }}</th>
                        <th class="p-3.5">{{ __('رقم الهاتف') }}</th>
                        <th class="p-3.5">{{ __('الراتب الشهري الأساسي') }}</th>
                        <th class="p-3.5">{{ __('تاريخ التعيين') }}</th>
                        <th class="p-3.5 text-center">{{ __('الحالة') }}</th>
                        <th class="p-3.5 text-center">{{ __('الإجراءات') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($employees as $emp)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="p-3.5 font-bold text-slate-400">{{ $emp->id }}</td>
                            <td class="p-3.5 font-black text-slate-900">
                                <a href="{{ route('employees.show', $emp) }}" class="hover:text-[#0b5497] hover:underline">
                                    {{ $emp->name }}
                                </a>
                            </td>
                            <td class="p-3.5 font-semibold text-slate-600">{{ $emp->job_title ?: '—' }}</td>
                            <td class="p-3.5 font-medium tabular-nums">{{ $emp->phone ?: '—' }}</td>
                            <td class="p-3.5 font-bold text-slate-900 tabular-nums">{{ format_money($emp->salary) }}</td>
                            <td class="p-3.5 text-slate-500 tabular-nums">{{ $emp->hire_date ? $emp->hire_date->format('Y-m-d') : '—' }}</td>
                            <td class="p-3.5 text-center font-bold text-slate-700">
                                @if($emp->status === 'active')
                                    {{ __('على رأس عمله') }}
                                @elseif($emp->status === 'on_leave')
                                    {{ __('في إجازة') }}
                                @else
                                    {{ __('متوقف') }}
                                @endif
                            </td>
                            <td class="p-3.5 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('employees.show', $emp) }}" class="px-3 py-1 bg-[#0b5497] hover:bg-[#073b6b] text-white font-bold rounded-lg text-[11px] shadow-sm transition">
                                        {{ __('السجل المالي') }}
                                    </a>
                                    <a href="{{ route('employees.edit', $emp) }}" class="px-2.5 py-1 text-slate-600 hover:text-slate-900 border border-slate-200 hover:bg-slate-50 font-bold rounded-lg text-[11px] transition">
                                        {{ __('تعديل') }}
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-8 text-center text-slate-400 font-medium">
                                {{ __('لا يوجد موظفون مسجلون حالياً.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($employees->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $employees->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
