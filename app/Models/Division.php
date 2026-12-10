<?php

namespace App\Models;

use App\Enums\DivisionPosition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Division extends Model
{
    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'short_name',
        'description',
        'logo',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function periodAssignments(): HasMany
    {
        return $this->hasMany(PeriodUser::class);
    }

    public function isBphDivision(): bool
    {
        return $this->slug === 'badan-pengurus-harian'
            || strtoupper((string) $this->short_name) === 'BPH'
            || str_contains(strtolower((string) $this->name), 'badan pengurus harian');
    }

    public function isSubdivision(): bool
    {
        return $this->parent_id !== null;
    }

    /**
     * Allowed positions for this division/subdivision:
     * - BPH -> Ketua Umum, Sekretaris, Bendahara
     * - Subdivisi (PEMTEK, Medfo, Medsos, Hubungan Luar) -> Kepala Subdivisi, Anggota
     * - Divisi Induk non-BPH (PSDM, LITBANG, HUMAS, MEDIATEK) -> Kepala Divisi, Anggota
     *
     * @return array<int, DivisionPosition>
     */
    public function allowedPositions(): array
    {
        if ($this->isBphDivision()) {
            return [
                DivisionPosition::KetuaUmum,
                DivisionPosition::Sekretaris,
                DivisionPosition::Bendahara,
            ];
        }

        if ($this->isSubdivision()) {
            return [
                DivisionPosition::KepalaSubdivisi,
                DivisionPosition::Anggota,
            ];
        }

        return [
            DivisionPosition::KepalaDivisi,
            DivisionPosition::Anggota,
        ];
    }
}
