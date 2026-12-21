<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IthingsProduct extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'photo',
        'price',
        'size',
        'description',
        'status',
        'order_type',
        'stock',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'status' => 'boolean',
            'stock' => 'integer',
            'is_featured' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(IthingsCategory::class, 'category_id');
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', true);
    }

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp '.number_format((float) $this->price, 0, ',', '.');
    }

    /**
     * @return array<int, string>
     */
    public function getVariantOptionsAttribute(): array
    {
        if (! filled($this->size)) {
            return [];
        }

        return collect(preg_split('/[,\/|]+/', (string) $this->size) ?: [])
            ->map(fn (string $variant): string => trim($variant))
            ->filter(fn (string $variant): bool => $variant !== '')
            ->values()
            ->all();
    }

    public function getOrderTypeLabelAttribute(): string
    {
        return $this->order_type === 'ready' ? 'Ready Stock' : 'Pre-Order';
    }

    public function isAvailableForOrder(): bool
    {
        if (! $this->status) {
            return false;
        }

        if ($this->order_type === 'ready' && $this->stock !== null) {
            return $this->stock > 0;
        }

        return true;
    }
}
