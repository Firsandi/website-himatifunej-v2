<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IthingsProduct extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'photo',
        'gallery_photos',
        'size_chart_photo',
        'price',
        'compare_price',
        'size',
        'description',
        'status',
        'order_type',
        'stock',
        'is_featured',
        'badge_label',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'compare_price' => 'decimal:2',
            'gallery_photos' => 'array',
            'status' => 'boolean',
            'stock' => 'integer',
            'is_featured' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(IthingsCategory::class, 'category_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(IthingsOrderItem::class, 'product_id');
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', true);
    }

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp '.number_format((float) $this->price, 0, ',', '.');
    }

    public function getFormattedComparePriceAttribute(): ?string
    {
        if (! $this->compare_price || (float) $this->compare_price <= (float) $this->price) {
            return null;
        }

        return 'Rp '.number_format((float) $this->compare_price, 0, ',', '.');
    }

    public function getDiscountPercentAttribute(): ?int
    {
        if (! $this->compare_price || (float) $this->compare_price <= (float) $this->price) {
            return null;
        }

        return (int) round((((float) $this->compare_price - (float) $this->price) / (float) $this->compare_price) * 100);
    }

    /**
     * @return array<int, string>
     */
    public function getAllPhotosAttribute(): array
    {
        $photos = [];

        if (filled($this->photo)) {
            $photos[] = asset('storage/'.$this->photo);
        }

        if (is_array($this->gallery_photos)) {
            foreach ($this->gallery_photos as $path) {
                if (filled($path)) {
                    $photos[] = asset('storage/'.$path);
                }
            }
        }

        if (empty($photos)) {
            $photos[] = asset('img/placeholder/product-image-default.svg');
        }

        return array_values(array_unique($photos));
    }

    /**
     * @return array<int, string>
     */
    public function getVariantOptionsAttribute(): array
    {
        if (! filled($this->size)) {
            return [];
        }

        $scale = ['XXS', 'XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL', 'XXXXL', 'XXXXXL'];
        $aliases = [
            '2XL' => 'XXL',
            '3XL' => 'XXXL',
            '4XL' => 'XXXXL',
            '5XL' => 'XXXXXL',
        ];

        $tokens = collect(preg_split('/[,\/|]+/', (string) $this->size) ?: [])
            ->map(fn (string $variant): string => trim($variant))
            ->filter(fn (string $variant): bool => $variant !== '');

        $expanded = [];
        foreach ($tokens as $token) {
            if (preg_match('/^([A-Za-z0-9]+)\s*(?:-|–|—|s\/?d|to)\s*([A-Za-z0-9]+)$/i', $token, $matches)) {
                $startRaw = strtoupper($matches[1]);
                $endRaw = strtoupper($matches[2]);
                $startNorm = $aliases[$startRaw] ?? $startRaw;
                $endNorm = $aliases[$endRaw] ?? $endRaw;

                $startIdx = array_search($startNorm, $scale, true);
                $endIdx = array_search($endNorm, $scale, true);

                if ($startIdx !== false && $endIdx !== false && $startIdx <= $endIdx) {
                    for ($i = $startIdx; $i <= $endIdx; $i++) {
                        $expanded[] = $scale[$i];
                    }

                    continue;
                }
            }

            $expanded[] = $token;
        }

        return array_values(array_unique($expanded));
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
