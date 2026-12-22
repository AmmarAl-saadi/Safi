<x-app-layout>
    <x-slot name="header">
        {{ __('إضافة موظف جديد') }}
    </x-slot>

    <div class="max-w-2xl mx-auto bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
        <div class="flex items-center justify-between pb-4 mb-6 border-b border-slate-100">
            <div>
                <h2 class="text-base font-black text-slate-800">{{ __('بيانات الموظف الجديد') }}</h2>
                <p class="text-xs text-slate-400 mt-0.5">{{ __('أدخل بيانات الموظف والراتب الأساسي ليتم ربطه بالحسابات والمصاريف.') }}</p>
            </div>
            <a href="{{ route('employees.index') }}" class="text-xs text-slate-500 hover:text-slate-800 font-bold">
                {{ __('العودة للقائمة') }}
            </a>
        </div>

        <form method="POST" action="{{ route('employees.store') }}" class="space-y-4 text-xs font-bold text-slate-700">
            @csrf

            <div>
                <label class="block mb-1">{{ __('اسم الموظف') }} <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="اسم الموظف الكامل" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]" />
                @error('name') <span class="text-rose-500 text-[11px]">{{ $message }}</span> @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block mb-1">{{ __('المسمى الوظيفي') }}</label>
                    <input type="text" name="job_title" value="{{ old('job_title') }}" placeholder="المسمى الوظيفي" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]" />
                </div>

                <div>
                    <label class="block mb-1">{{ __('رقم الهاتف') }}</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" placeholder="079XXXXXXX" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]" />
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block mb-1">{{ __('الراتب الشهري الأساسي (JOD)') }} <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.001" name="salary" value="{{ old('salary', '0.000') }}" required class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F] font-bold text-slate-900" />
                    @error('salary') <span class="text-rose-500 text-[11px]">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block mb-1">{{ __('تاريخ التعيين') }}</label>
                    <input type="date" name="hire_date" value="{{ old('hire_date', date('Y-m-d')) }}" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]" />
                </div>
            </div>

            <div>
                <label class="block mb-1">{{ __('حالة الموظف') }} <span class="text-rose-500">*</span></label>
                <select name="status" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]">
                    <option value="active" {{ old('status') === 'active' ? 'selected' : '' }}>{{ __('على رأس عمله') }}</option>
                    <option value="on_leave" {{ old('status') === 'on_leave' ? 'selected' : '' }}>{{ __('في إجازة') }}</option>
                    <option value="terminated" {{ old('status') === 'terminated' ? 'selected' : '' }}>{{ __('منتهي العقد / متوقف') }}</option>
                </select>
            </div>

            <div>
                <label class="block mb-1">{{ __('ملاحظات إضافية') }}</label>
                <textarea name="notes" rows="3" placeholder="ملاحظات..." class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]">{{ old('notes') }}</textarea>
            </div>

            <div class="pt-4 flex items-center justify-end gap-3">
                <a href="{{ route('employees.index') }}" class="px-4 py-2 border border-slate-200 text-slate-600 rounded-xl hover:bg-slate-50 transition">
                    {{ __('إلغاء') }}
                </a>
                <button type="submit" class="px-6 py-2.5 bg-[#66001F] hover:bg-[#52001A] text-white rounded-xl font-bold shadow-md transition">
                    {{ __('حفظ الموظف') }}
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
