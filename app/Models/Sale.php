<?php

namespace App\Models;

use App\Enums\TransactionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_no',
        'purchase_id',
        'price',
        'to_party_id',
        'status',
        'date',
        'notes',
    ];

    protected $casts = [
        'price' => 'decimal:3',
        'status' => TransactionStatus::class,
        'date' => 'date:Y-m-d',
    ];

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class, 'purchase_id')->withTrashed();
    }

    public function toParty(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'to_party_id')->withTrashed();
    }

    public function treasuryTransaction(): HasOne
    {
        return $this->hasOne(TreasuryTransaction::class, 'related_id')->where('category', 'sale');
    }

    public function getProfitAttribute(): float
    {
        $buyPrice = (float) ($this->purchase?->price ?? 0);
        $sellPrice = (float) $this->price;

        return $sellPrice - $buyPrice;
    }

    public function isProfit(): bool
    {
        return $this->profit > 0;
    }

    public function isLoss(): bool
    {
        return $this->profit < 0;
    }

    public function scopeDone(Builder $query): Builder
    {
        return $query->where('status', TransactionStatus::DONE->value);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', TransactionStatus::PENDING->value);
    }
}
