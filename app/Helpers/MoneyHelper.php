<?php

namespace App\Helpers;

class MoneyHelper
{
    public static function format(float|int|string|null $amount, ?string $currency = null, ?int $decimals = null): string
    {
        $val = (float) ($amount ?? 0);
        $curr = $currency ?? config('app.currency', 'JOD');
        $dec = $decimals ?? (int) config('app.currency_decimals', 3);

        $formatted = number_format($val, $dec, '.', ',');

        $locale = app()->getLocale();
        if ($locale === 'ar') {
            $currencyLabel = match ($curr) {
                'JOD' => 'JOD',
                'USD' => '$',
                'EUR' => '€',
                'SAR' => "\u{0631}.\u{0633}",
                'AED' => "\u{062F}.\u{0625}",
                default => $curr,
            };

            return $formatted."\u{00A0}".$currencyLabel;
        }

        return $formatted."\u{00A0}".$curr;
    }
}
