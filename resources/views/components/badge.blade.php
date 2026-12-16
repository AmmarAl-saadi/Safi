@props(['status'])

@php
    $statusEnum = $status instanceof \App\Enums\TransactionStatus 
        ? $status 
        : \App\Enums\TransactionStatus::tryFrom((string)$status);
@endphp

@if($statusEnum)
    <span {{ $attributes->merge(['class' => 'inline-flex items-center text-xs font-bold ' . $statusEnum->badgeClasses()]) }}>
        <span class="w-2 h-2 rounded-full {{ $statusEnum === \App\Enums\TransactionStatus::DONE ? 'bg-emerald-600' : 'bg-amber-600' }} {{ app()->getLocale() === 'ar' ? 'ml-1.5' : 'mr-1.5' }}"></span>
        {{ $statusEnum->label() }}
    </span>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex items-center text-xs font-bold text-slate-700']) }}>
        {{ $status }}
    </span>
@endif

