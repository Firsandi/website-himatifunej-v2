<?php

namespace App\Models;

use App\Enums\DivisionPosition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PeriodUser extends Model
{
    protected $table = 'period_user';

    protected $fillable = [
        'period_id',
        'user_id',
        'division_id',
        'position',
        'delegation',
        'sort_order',
        'photo',
        'profile_video',
    ];

    protected function casts(): array
    {
        return [
            'position' => DivisionPosition::class,
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function effectivePhoto(): ?string
    {
        return $this->photo ?: $this->user?->photo;
    }

    public function effectiveProfileVideo(): ?string
    {
        return $this->profile_video ?: $this->user?->profile_video;
    }
}
