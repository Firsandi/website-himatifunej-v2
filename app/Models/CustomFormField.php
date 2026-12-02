<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomFormField extends Model
{
    public const TYPES = [
        'short_text' => 'Jawaban Singkat',
        'long_text' => 'Paragraf',
        'email' => 'Email',
        'number' => 'Angka',
        'date' => 'Tanggal',
        'radio' => 'Pilihan Ganda',
        'checkbox' => 'Kotak Centang',
        'select' => 'Dropdown',
        'file' => 'Upload File',
    ];

    public const ELECTION_ROLES = [
        '' => 'Tidak Dipetakan',
        'nim' => 'NIM Pemilih Pemilu',
        'voting_mode' => 'Pilihan Mode (Online / Offline)',
    ];

    protected $fillable = [
        'custom_form_id',
        'label',
        'description',
        'type',
        'election_role',
        'options',
        'is_required',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'is_required' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(CustomForm::class, 'custom_form_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(CustomFormAnswer::class, 'field_id');
    }

    public function hasOptions(): bool
    {
        return in_array($this->type, ['radio', 'checkbox', 'select'], true);
    }
}
