<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Income extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'amount',
        'date',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:3',
        'date' => 'date:Y-m-d',
    ];
}
