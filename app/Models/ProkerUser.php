<?php

namespace App\Models;

use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProkerUser extends Model
{
    protected $fillable = [
        'proker_id',
        'proker_division_id',
        'user_id',
        'level',
        'status',
        'assigned_by',
        'approved_by',
        'approved_at',
        'name',
        'nim',
        'phone',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'level' => ProkerMemberLevel::class,
            'status' => ProkerAssignmentStatus::class,
            'approved_at' => 'datetime',
        ];
    }

    public function proker(): BelongsTo
    {
        return $this->belongsTo(Proker::class);
    }

    public function prokerDivision(): BelongsTo
    {
        return $this->belongsTo(ProkerDivision::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopeOfficial(Builder $query): Builder
    {
        return $query->where('status', ProkerAssignmentStatus::Ditetapkan);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', ProkerAssignmentStatus::Diajukan);
    }
}
