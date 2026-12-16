<?php

namespace App\Services;

use App\Models\PurchaseInvoice;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class InvoiceNumberService
{
    /**
     * How long a reserved number stays valid before the next one is offered.
     */
    private const RESERVATION_TTL_MINUTES = 30;

    /**
     * Document prefix per invoice type.
     *
     * @var array<string, string>
     */
    private const PREFIXES = [
        'sale' => 'SL',
        'purchase' => 'INV',
    ];

    /**
     * Reserve the document number that the printed invoice shows, so the PDF and
     * the saved record always carry the same number.
     */
    public function reserve(string $type, ?int $userId = null): string
    {
        $key = $this->cacheKey($type, $userId);
        $reserved = Cache::get($key);

        if (is_string($reserved) && ! $this->exists($type, $reserved)) {
            return $reserved;
        }

        $number = $this->next($type);

        Cache::put($key, $number, now()->addMinutes(self::RESERVATION_TTL_MINUTES));

        return $number;
    }

    /**
     * Take the reserved number when saving. A fresh number is generated when the
     * reservation expired or was already used by another document.
     */
    public function assign(string $type, ?int $userId = null): string
    {
        $reserved = Cache::pull($this->cacheKey($type, $userId));

        if (is_string($reserved) && ! $this->exists($type, $reserved)) {
            return $reserved;
        }

        return $this->next($type);
    }

    /**
     * Build the next free document number, e.g. "INV-261121-0001".
     */
    public function next(string $type, ?string $targetDate = null): string
    {
        $date = $targetDate ? Carbon::parse($targetDate) : now('Asia/Amman');
        $dateKey = $date->format('ymd');
        $prefix = self::PREFIXES[$type] ?? 'INV';
        $sequence = $this->sequenceForDate($type, $dateKey) + 1;

        do {
            $number = sprintf('%s-%s-%04d', $prefix, $dateKey, $sequence);
            $sequence++;
        } while ($this->exists($type, $number));

        return $number;
    }

    private function sequenceForDate(string $type, string $dateKey): int
    {
        $prefix = (self::PREFIXES[$type] ?? 'INV').'-'.$dateKey.'-%';

        return match ($type) {
            'sale' => Sale::where('invoice_no', 'like', $prefix)->count(),
            default => PurchaseInvoice::withTrashed()->where('invoice_no', 'like', $prefix)->count(),
        };
    }

    private function exists(string $type, string $number): bool
    {
        return match ($type) {
            'sale' => Sale::where('invoice_no', $number)->exists(),
            default => PurchaseInvoice::withTrashed()->where('invoice_no', $number)->exists(),
        };
    }

    private function cacheKey(string $type, ?int $userId): string
    {
        return sprintf('invoice-number:%s:%s', $type, $userId ?? 'guest');
    }
}
