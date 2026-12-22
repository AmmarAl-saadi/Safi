<x-app-layout>
    <x-slot name="header">
        {{ __('safi.parties_title') }}
    </x-slot>

    <!-- Top Action & Filter Bar -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <!-- Search -->
        <form method="GET" action="{{ route('parties.index') }}" class="flex items-center gap-2 max-w-md w-full">
            <input type="text" name="search" value="{{ $search }}" placeholder="{{ __('safi.search') }}" class="w-full text-sm rounded-xl border-slate-300 shadow-sm focus:border-[#66001F] focus:ring-[#66001F]" />
            <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-xl shadow-sm">
                {{ __('safi.filter') }}
            </button>
            @if($search)
                <a href="{{ route('parties.index') }}" class="text-xs text-slate-500 hover:text-slate-800 underline">
                    {{ __('safi.reset') }}
                </a>
            @endif
        </form>

        <a href="{{ route('parties.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-[#66001F] hover:bg-[#52001A] text-white text-xs font-bold rounded-xl shadow-sm transition">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            {{ __('safi.new_party') }}
        </a>
    </div>

    <!-- Parties Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-6 py-3.5 text-start">#</th>
                        <th class="px-6 py-3.5 text-start">{{ __('safi.party_name') }}</th>
                        <th class="px-6 py-3.5 text-start">{{ __('safi.party_phone') }}</th>
                        <th class="px-6 py-3.5 text-start">{{ __('safi.purchases') }} ({{ __('safi.supplier') }})</th>
                        <th class="px-6 py-3.5 text-start">{{ __('safi.sales') }} ({{ __('safi.customer') }})</th>
                        <th class="px-6 py-3.5 text-end">{{ __('safi.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($parties as $party)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-6 py-4 text-xs text-slate-400">{{ $loop->iteration + ($parties->currentPage() - 1) * $parties->perPage() }}</td>
                            <td class="px-6 py-4 font-bold text-slate-900">
                                <a href="{{ route('parties.show', $party) }}" class="text-[#66001F] hover:underline">
                                    {{ $party->name }}
                                </a>
                            </td>
                            <td class="px-6 py-4 text-xs text-slate-600 ">{{ $party->phone ?? '-' }}</td>
                            <td class="px-6 py-4 text-xs">
                                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 font-bold">
                                    {{ $party->purchases_count }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-xs">
                                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 font-bold">
                                    {{ $party->sales_count }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-end">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('parties.show', $party) }}" class="p-1.5 text-slate-500 hover:text-emerald-700 rounded-lg hover:bg-slate-100" title="{{ __('safi.details') }}">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </a>
                                    <a href="{{ route('parties.edit', $party) }}" class="p-1.5 text-slate-500 hover:text-ocean-700 rounded-lg hover:bg-slate-100" title="{{ __('safi.edit') }}">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </a>
                                    @if($party->purchases_count == 0 && $party->sales_count == 0)
                                        <form method="POST" action="{{ route('parties.destroy', $party) }}" onsubmit="return confirm('{{ __('safi.confirm_delete_msg') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1.5 text-slate-500 hover:text-rose-700 rounded-lg hover:bg-slate-100" title="{{ __('safi.delete') }}">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-sm text-slate-500">
                                {{ __('safi.no_records') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($parties->hasPages())
            <div class="px-6 py-4 border-t border-slate-200">
                {{ $parties->links() }}
            </div>
        @endif
    </div>
</x-app-layout>

