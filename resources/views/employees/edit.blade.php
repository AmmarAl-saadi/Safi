<x-app-layout>
    <x-slot name="header">
        {{ __('تعديل بيانات الموظف') }}: {{ $employee->name }}
    </x-slot>

    <div class="max-w-2xl mx-auto bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
        <div class="flex items-center justify-between pb-4 mb-6 border-b border-slate-100">
            <div>
                <h2 class="text-base font-black text-slate-800">{{ __('تعديل بيانات الموظف') }}</h2>
                <p class="text-xs text-slate-400 mt-0.5">{{ __('تعديل الراتب أو المسمى الوظيفي أو الحالة.') }}</p>
            </div>
            <a href="{{ route('employees.show', $employee) }}" class="text-xs text-slate-500 hover:text-slate-800 font-bold">
                {{ __('العودة للملف المالي') }}
            </a>
        </div>

        <form method="POST" action="{{ route('employees.update', $employee) }}" class="space-y-4 text-xs font-bold text-slate-700">
            @csrf
            @method('PUT')

            <div>
                <label class="block mb-1">{{ __('اسم الموظف') }} <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $employee->name) }}" required class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]" />
                @error('name') <span class="text-rose-500 text-[11px]">{{ $message }}</span> @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block mb-1">{{ __('المسمى الوظيفي') }}</label>
                    <input type="text" name="job_title" value="{{ old('job_title', $employee->job_title) }}" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]" />
                </div>

                <div>
                    <label class="block mb-1">{{ __('رقم الهاتف') }}</label>
                    <input type="text" name="phone" value="{{ old('phone', $employee->phone) }}" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]" />
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block mb-1">{{ __('الراتب الشهري الأساسي (JOD)') }} <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.001" name="salary" value="{{ old('salary', $employee->salary) }}" required class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F] font-bold text-slate-900" />
                    @error('salary') <span class="text-rose-500 text-[11px]">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block mb-1">{{ __('تاريخ التعيين') }}</label>
                    <input type="date" name="hire_date" value="{{ old('hire_date', $employee->hire_date?->format('Y-m-d')) }}" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]" />
                </div>
            </div>

            <div>
                <label class="block mb-1">{{ __('حالة الموظف') }} <span class="text-rose-500">*</span></label>
                <select name="status" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]">
                    <option value="active" {{ old('status', $employee->status) === 'active' ? 'selected' : '' }}>{{ __('على رأس عمله') }}</option>
                    <option value="on_leave" {{ old('status', $employee->status) === 'on_leave' ? 'selected' : '' }}>{{ __('في إجازة') }}</option>
                    <option value="terminated" {{ old('status', $employee->status) === 'terminated' ? 'selected' : '' }}>{{ __('منتهي العقد / متوقف') }}</option>
                </select>
            </div>

            <div>
                <label class="block mb-1">{{ __('ملاحظات إضافية') }}</label>
                <textarea name="notes" rows="3" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]">{{ old('notes', $employee->notes) }}</textarea>
            </div>

            <div class="pt-4 flex items-center justify-between">
                <button type="button" onclick="if(confirm('هل أنت متأكد من حذف هذا الموظف؟')) document.getElementById('deleteForm').submit();" class="text-rose-600 hover:text-rose-800 text-xs font-bold underline">
                    {{ __('حذف الموظف') }}
                </button>

                <div class="flex items-center gap-3">
                    <a href="{{ route('employees.show', $employee) }}" class="px-4 py-2 border border-slate-200 text-slate-600 rounded-xl hover:bg-slate-50 transition">
                        {{ __('إلغاء') }}
                    </a>
                    <button type="submit" class="px-6 py-2.5 bg-[#66001F] hover:bg-[#52001A] text-white rounded-xl font-bold shadow-md transition">
                        {{ __('حفظ التعديلات') }}
                    </button>
                </div>
            </div>
        </form>

        <form id="deleteForm" method="POST" action="{{ route('employees.destroy', $employee) }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    </div>
</x-app-layout>
