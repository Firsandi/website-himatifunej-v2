<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
            : $this->forms()->withCount('submissions')->get();

        return $forms->first(fn (CustomForm $form): bool => $form->isAcceptingResponses());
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
