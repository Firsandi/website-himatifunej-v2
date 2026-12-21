<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IthingsPromo extends Model
{
    protected $fillable = [
        'code',
        'name',
        'discount_type',
        'discount_value',
        'max_discount',
        'min_subtotal',
        'max_uses',
        'used_count',
        'max_uses_per_buyer',
        'buyer_type_restriction',
        'starts_at',
        'ends_at',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'min_subtotal' => 'decimal:2',
            'max_uses' => 'integer',
            'used_count' => 'integer',
            'max_uses_per_buyer' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(IthingsOrder::class, 'promo_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isWithinSchedule(): bool
    {
        $now = now();

        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }

        if ($this->ends_at && $now->gt($this->ends_at)) {
            return false;
        }

        return true;
    }

    public function calculateDiscount(float $subtotal): float
    {
        if ($subtotal <= 0) {
            return 0.0;
        }

        if ($this->discount_type === 'percent') {
            $discount = round($subtotal * ((float) $this->discount_value / 100), 2);
            if ($this->max_discount !== null && (float) $this->max_discount > 0) {
                $discount = min($discount, (float) $this->max_discount);
            }
        } else {
            $discount = (float) $this->discount_value;
        }

        return max(0.0, min($discount, $subtotal));
    }

    public function getDiscountLabelAttribute(): string
    {
        if ($this->discount_type === 'percent') {
            $label = rtrim(rtrim(number_format((float) $this->discount_value, 2, '.', ''), '0'), '.').'%';
            if ($this->max_discount !== null && (float) $this->max_discount > 0) {
                $label .= ' (maks Rp '.number_format((float) $this->max_discount, 0, ',', '.').')';
            }

            return $label;
        }

        return 'Rp '.number_format((float) $this->discount_value, 0, ',', '.');
    }
}
