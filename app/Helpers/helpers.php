<?php

use App\Helpers\MoneyHelper;

if (! function_exists('format_money')) {
    function format_money(float|int|string|null $amount, ?string $currency = null, ?int $decimals = null): string
    {
        return MoneyHelper::format($amount, $currency, $decimals);
    }
}
