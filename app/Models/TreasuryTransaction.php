<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TreasuryTransaction extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'type',
        'amount',
        'payment_method',
        'cheque_number',
        'cheque_due_date',
        'status',
        'category',
        'related_id',
        'title',
        'date',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:3',
        'date' => 'date:Y-m-d',
        'cheque_due_date' => 'date:Y-m-d',
    ];

    public function isIn(): bool
    {
        return $this->type === 'in';
    }

    public function isOut(): bool
    {
        return $this->type === 'out';
    }

    public function isCash(): bool
    {
        return $this->payment_method === 'cash';
    }

    public function isCheque(): bool
    {
        return $this->payment_method === 'cheque';
    }

    public function isCliq(): bool
    {
        return $this->payment_method === 'cliq';
    }

    public function isCredit(): bool
    {
        return $this->payment_method === 'credit';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
