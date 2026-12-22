<x-app-layout>
    <x-slot name="header">
        {{ __('safi.expenses') }}
    </x-slot>

    <!-- Top Action & Filter Bar -->
    <div class="mb-6 space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <h2 class="text-sm font-bold text-slate-700 flex items-center gap-2">
                <span>{{ __('safi.total_expenses') }}:</span>
                <span class="text-rose-600 font-extrabold text-base">{{ format_money($totalAmount) }}</span>
            </h2>

            <a href="{{ route('expenses.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-[#66001F] hover:bg-[#52001A] text-white text-xs font-bold rounded-xl shadow-sm transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                {{ __('safi.new_expense') }}
            </a>
        </div>

        <form method="GET" action="{{ route('expenses.index') }}" class="p-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">{{ __('safi.search') }}</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="{{ __('safi.expense_title') }}..." class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]" />
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">{{ __('safi.date_from') }}</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]" />
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">{{ __('safi.date_to') }}</label>
                <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full text-xs rounded-xl border-slate-300 focus:border-[#66001F] focus:ring-[#66001F]" />
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-xl shadow-sm">
                    {{ __('safi.filter') }}
                </button>
                <a href="{{ route('expenses.index') }}" class="px-3 py-2 text-xs text-slate-500 hover:text-slate-800 bg-slate-100 rounded-xl">
                    {{ __('safi.reset') }}
                </a>
            </div>
        </form>
    </div>

    <!-- Expenses Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-6 py-3.5 text-start">#</th>
                        <th class="px-6 py-3.5 text-start">{{ __('safi.expense_title') }}</th>
                        <th class="px-6 py-3.5 text-start">{{ __('safi.amount') }}</th>
                        <th class="px-6 py-3.5 text-start">{{ __('safi.date') }}</th>
                        <th class="px-6 py-3.5 text-end">{{ __('safi.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($expenses as $e)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-6 py-4 text-xs text-slate-400">{{ $loop->iteration + ($expenses->currentPage() - 1) * $expenses->perPage() }}</td>
                            <td class="px-6 py-4">
                                <span class="font-bold text-slate-900 block">{{ $e->title }}</span>
                                @if($e->notes)
                                    <span class="text-[11px] text-slate-400 line-clamp-1">{{ $e->notes }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 font-bold text-rose-600 ">{{ format_money($e->amount) }}</td>
                            <td class="px-6 py-4 text-xs text-slate-500 ">
                                <span class="font-bold text-slate-800 block text-xs leading-tight">{{ $e->date->format('Y-m-d') }}</span>
                                @if($e->created_at)
                                    <span class="text-[10px] text-slate-400 font-semibold block leading-tight mt-0.5">{{ $e->created_at->format('H:i') }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('expenses.edit', $e) }}" class="p-1.5 text-slate-400 hover:text-ocean-700 rounded-lg hover:bg-slate-100" title="{{ __('safi.edit') }}">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </a>

                                    <form method="POST" action="{{ route('expenses.destroy', $e) }}" onsubmit="return confirm('{{ __('safi.confirm_delete_msg') }}')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-700 rounded-lg hover:bg-slate-100" title="{{ __('safi.delete') }}">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-sm text-slate-500">
                                {{ __('safi.no_records') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($expenses->hasPages())
            <div class="px-6 py-4 border-t border-slate-200">
                {{ $expenses->links() }}
            </div>
        @endif
    </div>
</x-app-layout>

