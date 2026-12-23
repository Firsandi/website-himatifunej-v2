<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomFormSubmission extends Model
{
    protected $fillable = [
        'custom_form_id',
        'idempotency_key',
        'ip_address',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
        ];
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(CustomForm::class, 'custom_form_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(CustomFormAnswer::class, 'submission_id');
    }
}
