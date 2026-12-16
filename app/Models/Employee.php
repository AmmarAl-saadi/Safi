<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'job_title',
        'phone',
        'salary',
        'hire_date',
        'status',
        'notes',
    ];

    protected $casts = [
        'salary' => 'decimal:3',
        'hire_date' => 'date',
    ];

    public function transactions(): HasMany
    {
        return $this->hasMany(EmployeeTransaction::class);
    }

    public function totalPaidSalaries(): float
    {
        return (float) $this->transactions()->where('type', 'salary')->sum('amount');
    }

    public function totalAdvances(): float
    {
        return (float) $this->transactions()->where('type', 'advance')->sum('amount');
    }
}
