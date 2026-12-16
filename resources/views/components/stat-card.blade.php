@props(['title', 'value', 'sub' => null, 'isMoney' => true, 'color' => null])

<div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm hover:border-slate-300 transition duration-150 flex flex-col justify-between">
    <span class="block text-xs font-bold text-slate-500 leading-normal pb-1" title="{{ $title }}">{{ $title }}</span>
    <div class="mt-2 text-xl font-black text-slate-900 tracking-tight whitespace-nowrap overflow-hidden text-ellipsis">
        @if($isMoney)
            {{ format_money($value) }}
        @else
            {{ $value }}
        @endif
    </div>
    @if($sub)
        <div class="mt-1 text-[11px] font-medium text-slate-500 whitespace-nowrap">{{ $sub }}</div>
    @endif
</div>
