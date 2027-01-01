<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlottingWindow extends Model
{
    public const string STAGE_NOT_STARTED = 'not_started';

    public const string STAGE_PEMILIHAN = 'pemilihan';

    public const string STAGE_PENETAPAN = 'penetapan';

    public const string STAGE_PENGUMUMAN = 'pengumuman';

    protected $fillable = [
        'period_id',
        'starts_at',
        'ends_at',
        'announcement_target_at',
        'is_open',
        'opened_at',
        'is_finalized',
        'finalized_at',
        'finalized_by',
        'announced_notified_at',
        'max_same_division',
        'min_prokers',
        'max_prokers',
        'max_internal_per_proker',
        'count_bph_proker_toward_limit',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'announcement_target_at' => 'datetime',
            'is_open' => 'boolean',
            'opened_at' => 'datetime',
            'is_finalized' => 'boolean',
            'finalized_at' => 'datetime',
            'announced_notified_at' => 'datetime',
            'max_same_division' => 'integer',
            'min_prokers' => 'integer',
            'max_prokers' => 'integer',
            'max_internal_per_proker' => 'integer',
            'count_bph_proker_toward_limit' => 'boolean',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function isCurrentlyOpen(): bool
    {
        if (! $this->is_open || $this->is_finalized) {
            return false;
        }

        $now = now();

        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }

        if ($this->ends_at && $now->gt($this->ends_at)) {
            return false;
        }

        return true;
    }

    public function stage(): string
    {
        if ($this->is_finalized) {
            return self::STAGE_PENGUMUMAN;
        }

        if ($this->isCurrentlyOpen()) {
            return self::STAGE_PEMILIHAN;
        }

        $now = now();

        if ($this->starts_at && $now->lt($this->starts_at)) {
            return self::STAGE_NOT_STARTED;
        }

        if (! $this->is_open && $this->opened_at === null && (! $this->ends_at || $now->lt($this->ends_at))) {
            return self::STAGE_NOT_STARTED;
        }

        return self::STAGE_PENETAPAN;
    }

    public function stageLabel(): string
    {
        return match ($this->stage()) {
            self::STAGE_NOT_STARTED => 'Belum Dibuka',
            self::STAGE_PEMILIHAN => 'Tahap 1: Pemilihan',
            self::STAGE_PENETAPAN => 'Tahap 2: Penetapan',
            self::STAGE_PENGUMUMAN => 'Tahap 3: Pengumuman',
            default => 'Belum Dibuka',
        };
    }

    public function isNotStarted(): bool
    {
        return $this->stage() === self::STAGE_NOT_STARTED;
    }

    public function isPemilihan(): bool
    {
        return $this->stage() === self::STAGE_PEMILIHAN;
    }

    public function isPenetapan(): bool
    {
        return $this->stage() === self::STAGE_PENETAPAN;
    }

    public function isAnnounced(): bool
    {
        return $this->stage() === self::STAGE_PENGUMUMAN;
    }
}
