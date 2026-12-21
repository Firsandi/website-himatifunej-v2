<?php

namespace App\Enums;

enum IthingsPaymentStatus: string
{
    case Unpaid = 'unpaid';
    case Dp = 'dp';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum Bayar',
            self::Dp => 'DP',
            self::Paid => 'Lunas',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Unpaid => 'dash-badge-warning',
            self::Dp => 'dash-badge-info',
            self::Paid => 'dash-badge-success',
        };
    }
}
