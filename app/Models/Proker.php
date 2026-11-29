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
}
