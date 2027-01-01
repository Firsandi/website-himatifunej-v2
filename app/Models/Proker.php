<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Proker extends Model
{
    protected $fillable = [
        'period_id',
        'division_id',
        'name',
        'slug',
        'logo',
        'description',
        'is_registration_open',
        'status',
        'is_self_plotting_open',
        'allows_external_committee',
        'counts_toward_plotting_limit',
        'allow_first_period_co',
        'allowed_year_entry',
        'link_registration',
        'link_instagram',
        'link_storage_document',
        'link_storage_certificate',
        'link_storage_pdd_documentation',
        'link_contact_person',
        'timeline',
        'is_timeline_open',
        'dokumentasi',
        'is_dokumentasi_open',
    ];

    protected function casts(): array
    {
        return [
            'is_registration_open' => 'boolean',
            'status' => 'boolean',
            'is_self_plotting_open' => 'boolean',
            'allows_external_committee' => 'boolean',
            'counts_toward_plotting_limit' => 'boolean',
            'allow_first_period_co' => 'boolean',
            'allowed_year_entry' => 'integer',
            'is_timeline_open' => 'boolean',
            'is_dokumentasi_open' => 'boolean',
            'timeline' => 'array',
            'dokumentasi' => 'array',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function prokerUsers(): HasMany
    {
        return $this->hasMany(ProkerUser::class);
    }

    public function officialMembers(): HasMany
    {
        return $this->hasMany(ProkerUser::class)->official();
    }

    public function quotas(): HasMany
    {
        return $this->hasMany(ProkerDivisionQuota::class);
    }

    public function jobdesks(): HasMany
    {
        return $this->hasMany(ProkerJobdesk::class);
    }

    public function publicationTickets(): HasMany
    {
        return $this->hasMany(PublicationTicket::class);
    }

    public function archives(): HasMany
    {
        return $this->hasMany(ProkerArchive::class)->orderBy('id');
    }

    /**
     * Find matching prokers from the last 1-2 previous periods (same base name without trailing year)
     * to surface previous-year archive & jobdesk references right while submitting tasks.
     *
     * @return Collection<int, self>
     */
    public function previousPeriodMatches(int $limit = 2): Collection
    {
        $baseName = trim((string) preg_replace('/\s*(20\d{2}|19\d{2})(\s*\/\s*20\d{2})?\s*$/', '', $this->name));
        if ($baseName === '') {
            return collect();
        }

        $currentStartYear = $this->period?->startYear();

        return self::query()
            ->with([
                'period:id,name,slug',
                'archives',
                'jobdesks' => fn ($q) => $q->with('prokerDivision:id,name,slug')
                    ->whereNotNull('submission_url')
                    ->where('submission_url', '!=', ''),
            ])
            ->where('id', '!=', $this->id)
            ->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($baseName).'%'])
            ->get()
            ->filter(function (self $candidate) use ($currentStartYear): bool {
                $candYear = $candidate->period?->startYear();
                if ($currentStartYear !== null && $candYear !== null) {
                    return $candYear < $currentStartYear;
                }

                return true;
            })
            ->sortByDesc(fn (self $candidate): int => $candidate->period?->startYear() ?? 0)
            ->take($limit)
            ->values();
    }

    public function forms(): HasMany
    {
        return $this->hasMany(CustomForm::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function activeRegistrationForm(): ?CustomForm
    {
        $forms = $this->relationLoaded('forms')
            ? $this->forms
            : $this->forms()->withCount('submissions')->latest('id')->get();

        return $forms->first(fn (CustomForm $form): bool => $form->isAcceptingResponses() && $form->isProkerLinkApproved());
    }

    public function effectiveRegistrationUrl(): ?string
    {
        $activeForm = $this->activeRegistrationForm();
        if ($activeForm !== null) {
            return $activeForm->publicUrl();
        }

        if ($this->is_registration_open && filled($this->link_registration) && filter_var($this->link_registration, FILTER_VALIDATE_URL)) {
            return (string) $this->link_registration;
        }

        return null;
    }

    public function isEffectivelyRegistrationOpen(): bool
    {
        return $this->activeRegistrationForm() !== null || (bool) $this->is_registration_open;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', true);
    }

    /**
     * BPH Proker only manages committee/CO assignments on COD or direct-appointment / 2nd-period-only prokers.
     * On regular open-plotting prokers, BPH Umum appoints CO & approves plotting applicants.
     */
    public function allowsBphProkerCommitteeManagement(): bool
    {
        return ! $this->is_self_plotting_open
            || (bool) $this->allowed_year_entry
            || str_contains(strtolower((string) $this->slug), 'cod');
    }
}
