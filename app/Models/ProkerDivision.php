<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProkerDivision extends Model
{
    protected $fillable = [
        'proker_id',
        'name',
        'slug',
        'description',
        'default_jobdesk',
        'is_bph_proker',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_bph_proker' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function proker(): BelongsTo
    {
        return $this->belongsTo(Proker::class);
    }

    public function scopeGlobal(Builder $query): Builder
    {
        return $query->whereNull('proker_id');
    }

    public function scopeForProker(Builder $query, int $prokerId): Builder
    {
        return $query->where(function (Builder $q) use ($prokerId): void {
            $q->whereNull('proker_id')
                ->orWhere('proker_id', $prokerId);
        });
    }

    public function isProkerSpecific(): bool
    {
        return $this->proker_id !== null;
    }

    /**
     * Clean, concise display label without the "SIE." prefix and with standard HIMATIF abbreviations.
     */
    public function shortName(): string
    {
        $clean = trim((string) preg_replace('/^sie\.?\s+/i', '', (string) $this->name));
        $lower = mb_strtolower($clean);

        if (str_contains($lower, 'publikasi') || str_contains($lower, 'dekorasi') || str_contains($lower, 'dokumentasi') || $lower === 'pdd') {
            return 'PDD';
        }

        if (str_contains($lower, 'hubungan masyarakat') || $lower === 'humas') {
            return 'Humas';
        }

        if (str_contains($lower, 'perlengkapan') || $lower === 'perkap') {
            return 'Perlengkapan';
        }

        return $clean !== '' ? $clean : (string) $this->name;
    }

    public function prokerUsers(): HasMany
    {
        return $this->hasMany(ProkerUser::class);
    }

    public function quotas(): HasMany
    {
        return $this->hasMany(ProkerDivisionQuota::class);
    }

    public function jobdesks(): HasMany
    {
        return $this->hasMany(ProkerJobdesk::class);
    }
}
