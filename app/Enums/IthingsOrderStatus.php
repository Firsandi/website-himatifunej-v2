<?php

namespace App\Enums;

enum IthingsOrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case ReadyPickup = 'ready_pickup';
    case Shipped = 'shipped';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Konfirmasi',
            self::Confirmed => 'Dikonfirmasi / Menunggu Bayar',
            self::Processing => 'Diproses / Produksi',
            self::ReadyPickup => 'Siap Diambil',
            self::Shipped => 'Dikirim',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'dash-badge-warning',
            self::Confirmed => 'dash-badge-info',
            self::Processing => 'dash-badge-info',
            self::ReadyPickup => 'dash-badge-success',
            self::Shipped => 'dash-badge-info',
            self::Completed => 'dash-badge-success',
            self::Cancelled => 'dash-badge-danger',
        };
    }
}
