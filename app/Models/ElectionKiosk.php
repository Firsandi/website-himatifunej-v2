<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ElectionKiosk extends Model
{
    protected $fillable = [
        'election_id',
        'name',
        'code',
        'pairing_pin',
        'access_token',
        'active_voter_id',
        'unlocked_at',
        'expires_at',
        'last_seen_at',
        'last_voted_at',
        'tamper_alert_at',
        'tamper_reason',
        'tamper_count',
        'is_enabled',
    ];

    protected function casts(): array
    {
        return [
            'unlocked_at' => 'datetime',
            'expires_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'last_voted_at' => 'datetime',
            'tamper_alert_at' => 'datetime',
            'tamper_count' => 'integer',
            'is_enabled' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ElectionKiosk $kiosk): void {
            if (empty($kiosk->access_token)) {
                $kiosk->access_token = Str::random(48);
            }
        });
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function activeVoter(): BelongsTo
    {
        return $this->belongsTo(ElectionVoter::class, 'active_voter_id');
    }

    public function ensureAccessToken(): string
    {
        if (empty($this->access_token)) {
            $this->access_token = Str::random(48);
            $this->save();
        }

        return $this->access_token;
    }

    public function standaloneUrl(): string
    {
        return route('frontpage.pemilu.bilik.show', ['token' => $this->ensureAccessToken()]);
    }

    public function hasActiveTamperAlert(): bool
    {
        return $this->tamper_alert_at !== null;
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
