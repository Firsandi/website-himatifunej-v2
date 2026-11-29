<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AlumniReview extends Model
{
    protected $fillable = [
        'name',
        'nim',
        'phone',
        'angkatan',
        'tempat_kerja',
        'experience',
        'motivation',
        'instagram',
        'photo',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
