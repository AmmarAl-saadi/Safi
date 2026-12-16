<?php

namespace App\Models;

use App\Enums\TransactionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Purchase extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'purchase_invoice_id',
        'item',
        'price',
        'unit_price',
        'from_party_id',
        'representative',
        'status',
        'date',
        'notes',
    ];

    protected $casts = [
        'price' => 'decimal:3',
        'status' => TransactionStatus::class,
        'date' => 'date:Y-m-d',
    ];

    public function fromParty(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'from_party_id')->withTrashed();
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoice::class, 'purchase_invoice_id');
    }

    public function sale(): HasOne
    {
        return $this->hasOne(Sale::class, 'purchase_id');
    }

    public function isSold(): bool
    {
        return $this->sale !== null;
    }

    public function isInStock(): bool
    {
        return $this->sale === null;
    }

    public function scopeInStock(Builder $query): Builder
    {
        return $query->doesntHave('sale');
    }

    public function treasuryTransaction(): HasOne
    {
        return $this->hasOne(TreasuryTransaction::class, 'related_id')->where('category', 'purchase');
    }

    public function scopeSold(Builder $query): Builder
    {
        return $query->has('sale');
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
