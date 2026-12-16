<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Party extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'phone',
        'notes',
    ];

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class, 'from_party_id');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'to_party_id');
    }

    public function canBeDeleted(): bool
    {
        return $this->purchases()->count() === 0 && $this->sales()->count() === 0;
    }
}
