<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Election extends Model
{
    protected $fillable = [
        'year',
        'theme',
        'campaign_start_at',
        'voting_start_at',
        'voting_end_at',
        'announcement_at',
        'announcement_end_at',
        'is_active',
        'show_results_publicly',
    ];

    protected function casts(): array
    {
        return [
            'campaign_start_at' => 'datetime',
            'voting_start_at' => 'datetime',
            'voting_end_at' => 'datetime',
            'announcement_at' => 'datetime',
            'announcement_end_at' => 'datetime',
            'is_active' => 'boolean',
            'show_results_publicly' => 'boolean',
        ];
    }

    public function effectiveAnnouncementStart(): ?Carbon
    {
        return $this->announcement_at ?? $this->voting_end_at?->copy()->addHour();
    }

    public function effectiveAnnouncementEnd(): ?Carbon
    {
        return $this->announcement_end_at ?? $this->effectiveAnnouncementStart()?->copy()->addDays(7);
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(ElectionCandidate::class)->orderBy('nomor_urut');
    }

    public function voters(): HasMany
    {
        return $this->hasMany(ElectionVoter::class);
    }

    public function ballots(): HasMany
    {
        return $this->hasMany(ElectionBallot::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
