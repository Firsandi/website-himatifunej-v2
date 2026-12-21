<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CertificateTemplate extends Model
{
    public const FONT_OPTIONS = [
        'Playfair Display' => 'Playfair Display (Serif Elegan)',
        'Cinzel' => 'Cinzel (Serif Formal)',
        'Montserrat' => 'Montserrat (Sans Modern)',
        'Plus Jakarta Sans' => 'Plus Jakarta Sans (Sans Bersih)',
        'Bricolage Grotesque' => 'Bricolage Grotesque (Display HIMATIF)',
        'Instrument Sans' => 'Instrument Sans (UI HIMATIF)',
        'Great Vibes' => 'Great Vibes (Kaligrafi / Script)',
    ];

    protected $fillable = [
        'proker_id',
        'name',
        'category',
        'image_path',
        'layout_config',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'layout_config' => 'array',
        ];
    }

    public function proker(): BelongsTo
    {
        return $this->belongsTo(Proker::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function imageUrl(): string
    {
        return asset('storage/'.ltrim($this->image_path, '/'));
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function defaultLayoutConfig(): array
    {
        return [
            'name' => [
                'enabled' => true,
                'x' => 50,
                'y' => 48,
                'max_width' => 76,
                'font_family' => 'Playfair Display',
                'font_size' => 72,
                'font_weight' => '700',
                'color' => '#0B2538',
                'align' => 'center',
            ],
            'role' => [
                'enabled' => true,
                'x' => 50,
                'y' => 58,
                'max_width' => 68,
                'font_family' => 'Montserrat',
                'font_size' => 30,
                'font_weight' => '600',
                'color' => '#8C2518',
                'align' => 'center',
            ],
            'number' => [
                'enabled' => false,
                'x' => 50,
                'y' => 31,
                'max_width' => 55,
                'font_family' => 'Montserrat',
                'font_size' => 22,
                'font_weight' => '500',
                'color' => '#5F6368',
                'align' => 'center',
            ],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function resolvedLayoutConfig(): array
    {
        $defaults = self::defaultLayoutConfig();
        $saved = is_array($this->layout_config) ? $this->layout_config : [];

        $merged = [];
        foreach ($defaults as $slot => $slotDefaults) {
            $slotSaved = isset($saved[$slot]) && is_array($saved[$slot]) ? $saved[$slot] : [];
            $merged[$slot] = array_merge($slotDefaults, $slotSaved);
            $merged[$slot]['enabled'] = (bool) ($merged[$slot]['enabled'] ?? $slotDefaults['enabled']);
            $merged[$slot]['x'] = max(0, min(100, (float) ($merged[$slot]['x'] ?? $slotDefaults['x'])));
            $merged[$slot]['y'] = max(0, min(100, (float) ($merged[$slot]['y'] ?? $slotDefaults['y'])));
            $merged[$slot]['max_width'] = max(15, min(95, (float) ($merged[$slot]['max_width'] ?? $slotDefaults['max_width'])));
            $merged[$slot]['font_size'] = max(12, min(180, (int) ($merged[$slot]['font_size'] ?? $slotDefaults['font_size'])));
        }

        return $merged;
    }
}
