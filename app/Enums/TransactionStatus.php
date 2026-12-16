<?php

namespace App\Enums;

enum TransactionStatus: string
{
    case PENDING = 'pending';
    case DONE = 'done';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => __('safi.status_pending'),
            self::DONE => __('safi.status_done'),
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::PENDING => 'text-amber-800 font-bold',
            self::DONE => 'text-emerald-800 font-bold',
        };
    }
}
