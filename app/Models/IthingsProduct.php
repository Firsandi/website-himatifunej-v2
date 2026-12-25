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
        'model_3d',
        'price',
        'compare_price',
        'size',
        'option_groups',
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
            'option_groups' => 'array',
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

    public function getModel3dUrlAttribute(): ?string
    {
        if (filled($this->model_3d)) {
            if (str_starts_with($this->model_3d, 'models/') && file_exists(public_path($this->model_3d))) {
                return asset($this->model_3d);
            }

            return asset('storage/'.$this->model_3d);
        }

        // Default built-in 3D showcase for Jacket iThings if no custom GLB was uploaded
        $haystack = strtolower((string) $this->name.' '.(string) $this->slug);
        $defaultModelPath = public_path('models/jaket-ithings.glb');
        if ((str_contains($haystack, 'jacket') || str_contains($haystack, 'jaket'))
            && file_exists($defaultModelPath)) {
            return asset('models/jaket-ithings.glb').'?v='.filemtime($defaultModelPath);
        }

        return null;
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

    /**
     * Normalize structured option groups (surcharges & bundle slots) stored on this product.
     *
     * @return array<int, array{name: string, required: bool, choices: array<int, array{label: string, extra_price: float}>}>
     */
    public function normalizedOptionGroups(): array
    {
        $raw = is_array($this->option_groups) ? $this->option_groups : [];
        $normalized = [];

        foreach ($raw as $group) {
            if (! is_array($group)) {
                continue;
            }

            $groupName = trim((string) ($group['name'] ?? ''));
            if ($groupName === '') {
                continue;
            }

            $choices = [];
            foreach (($group['choices'] ?? []) as $choice) {
                if (! is_array($choice)) {
                    continue;
                }

                $label = trim((string) ($choice['label'] ?? ''));
                if ($label === '') {
                    continue;
                }

                $extra = max(0.0, (float) ($choice['extra_price'] ?? 0));
                $choices[] = [
                    'label' => $label,
                    'extra_price' => $extra,
                ];
            }

            if ($choices !== []) {
                $normalized[] = [
                    'name' => $groupName,
                    'required' => (bool) ($group['required'] ?? true),
                    'choices' => $choices,
                ];
            }
        }

        return $normalized;
    }

    /**
     * Strictly compute unit price (base price + server-validated option surcharges) and variant summary.
     *
     * @param  array<string, mixed>  $selectedOptions
     * @return array{unit_price: float, extra_price: float, variant_summary: ?string, errors: array<int, string>}
     */
    public function resolveSelectedOptions(array $selectedOptions, ?string $fallbackVariant = null): array
    {
        $groups = $this->normalizedOptionGroups();
        $basePrice = (float) $this->price;

        if ($groups === []) {
            $variant = filled($fallbackVariant) ? trim((string) $fallbackVariant) : null;

            return [
                'unit_price' => $basePrice,
                'extra_price' => 0.0,
                'variant_summary' => $variant,
                'errors' => [],
            ];
        }

        $extraTotal = 0.0;
        $parts = [];
        $errors = [];

        foreach ($groups as $group) {
            $groupName = $group['name'];
            $chosenRaw = $selectedOptions[$groupName] ?? null;
            $chosenLabel = is_string($chosenRaw) ? trim($chosenRaw) : '';

            if ($chosenLabel === '') {
                if ($group['required']) {
                    $errors[] = "Opsi \"{$groupName}\" untuk \"{$this->name}\" wajib dipilih.";
                }

                continue;
            }

            $matched = null;
            foreach ($group['choices'] as $choice) {
                if (strcasecmp($choice['label'], $chosenLabel) === 0) {
                    $matched = $choice;
                    break;
                }
            }

            if (! $matched) {
                $errors[] = "Pilihan \"{$chosenLabel}\" pada opsi \"{$groupName}\" untuk \"{$this->name}\" tidak valid.";

                continue;
            }

            $extra = (float) $matched['extra_price'];
            $extraTotal += $extra;
            $parts[] = $extra > 0
                ? "{$groupName}: {$matched['label']} (+Rp ".number_format($extra, 0, ',', '.').')'
                : "{$groupName}: {$matched['label']}";
        }

        $summary = $parts !== []
            ? implode(' | ', $parts)
            : (filled($fallbackVariant) ? trim((string) $fallbackVariant) : null);

        return [
            'unit_price' => round($basePrice + $extraTotal, 2),
            'extra_price' => round($extraTotal, 2),
            'variant_summary' => $summary,
            'errors' => $errors,
        ];
    }
}
