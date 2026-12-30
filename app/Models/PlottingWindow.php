<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlottingWindow extends Model
{
    protected $fillable = [
        'period_id',
        'starts_at',
        'ends_at',
        'is_open',
        'is_finalized',
        'finalized_at',
        'finalized_by',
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
            'is_open' => 'boolean',
            'is_finalized' => 'boolean',
            'finalized_at' => 'datetime',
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
}
