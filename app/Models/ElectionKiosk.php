<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ElectionKiosk extends Model
{
    protected $fillable = [
        'election_id',
        'name',
        'code',
        'pairing_pin',
        'active_voter_id',
        'unlocked_at',
        'expires_at',
        'last_seen_at',
        'last_voted_at',
        'is_enabled',
    ];

    protected function casts(): array
    {
        return [
            'unlocked_at' => 'datetime',
            'expires_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'last_voted_at' => 'datetime',
            'is_enabled' => 'boolean',
        ];
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function activeVoter(): BelongsTo
    {
        return $this->belongsTo(ElectionVoter::class, 'active_voter_id');
    }

    public function isOnline(): bool
    {
        return $this->last_seen_at !== null && $this->last_seen_at->greaterThanOrEqualTo(now()->subSeconds(12));
    }

    public function hasActiveSession(): bool
    {
        return $this->active_voter_id !== null
            && $this->expires_at !== null
            && $this->expires_at->isFuture();
    }
}
