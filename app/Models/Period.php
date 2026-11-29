<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Period extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'cabinet_name',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'period_user')
            ->withPivot(['division_id', 'position', 'sort_order'])
            ->withTimestamps();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(PeriodUser::class);
    }

    public function prokers(): HasMany
    {
        return $this->hasMany(Proker::class);
    }
}
