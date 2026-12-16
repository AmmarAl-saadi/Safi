@props(['amount', 'currency' => null, 'decimals' => null])

<span {{ $attributes->merge(['class' => 'font-semibold tracking-tight tabular-nums']) }}>
    {{ format_money($amount, $currency, $decimals) }}
</span>

