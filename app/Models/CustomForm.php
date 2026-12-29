<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomForm extends Model
{
    public const ACCENT_COLORS = [
        '#910E19' => 'Maroon HIMATIF',
        '#002F49' => 'Navy HIMATIF',
        '#0F766E' => 'Teal',
        '#1D4ED8' => 'Biru',
        '#7C3AED' => 'Ungu',
        '#B45309' => 'Amber',
    ];

    public const DUPLICATE_GUARD_OPTIONS = [
        '' => 'Tidak Dibatasi (Responden boleh isi lebih dari 1 kali)',
        'nim' => 'Batasi 1 Respon per NIM',
        'email' => 'Batasi 1 Respon per Email',
    ];

    protected $fillable = [
        'proker_id',
        'proker_link_status',
        'proker_link_note',
        'proker_link_approved_by',
        'proker_link_approved_at',
        'pending_proker_timeline',
        'election_id',
        'title',
        'slug',
        'description',
        'banner_image',
        'accent_color',
        'success_message',
        'is_active',
        'opens_at',
        'closes_at',
        'max_responses',
        'prevent_duplicate_by',
        'google_sheet_webhook_url',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
            'proker_link_approved_at' => 'datetime',
            'pending_proker_timeline' => 'array',
            'max_responses' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $form): void {
            if ($form->proker_id !== null && $form->proker_link_status === null) {
                $form->proker_link_status = 'approved';
            }
        });
    }

    public function proker(): BelongsTo
    {
        return $this->belongsTo(Proker::class);
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function fields(): HasMany
    {
        return $this->hasMany(CustomFormField::class)->orderBy('sort_order')->orderBy('id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(CustomFormSubmission::class)->latest('submitted_at');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function prokerLinkApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proker_link_approved_by');
    }

    public function isProkerLinkApproved(): bool
    {
        return $this->proker_id !== null && $this->proker_link_status === 'approved';
    }

    public function statusLabel(): string
    {
        if (! $this->is_active) {
            return 'Ditutup';
        }
        if ($this->opens_at !== null && $this->opens_at->isFuture()) {
            return 'Belum Dibuka';
        }
        if ($this->closes_at !== null && $this->closes_at->isPast()) {
            return 'Sudah Berakhir';
        }
        if ($this->max_responses !== null) {
            $count = $this->submissions_count ?? $this->submissions()->count();
            if ($count >= $this->max_responses) {
                return 'Kuota Penuh';
            }
        }

        return 'Dibuka';
    }

    public function isAcceptingResponses(): bool
    {
        return $this->statusLabel() === 'Dibuka';
    }

    public function publicUrl(): string
    {
        return url('/f/'.$this->slug);
    }
}
