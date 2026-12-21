<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IthingsBatch extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'close_date',
        'pickup_schedule',
        'pickup_location',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'close_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(IthingsOrder::class, 'batch_id');
    }
}
