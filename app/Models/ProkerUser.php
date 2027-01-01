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
        'priority',
        'wants_co',
        'submitted_at',
        'priority_override_reason',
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
            'priority' => 'integer',
            'wants_co' => 'boolean',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function isDraft(): bool
    {
        return $this->status === ProkerAssignmentStatus::Diajukan
            && $this->assigned_by === 'self'
            && $this->submitted_at === null;
    }

    public function isDraftOriginatedOfficial(): bool
    {
        return $this->status === ProkerAssignmentStatus::Ditetapkan
            && $this->assigned_by === 'self'
            && $this->submitted_at === null;
    }

    public function isVisibleToParticipant(?User $viewer = null): bool
    {
        if ($viewer && ($viewer->isAdmin() || $viewer->isBphUmum())) {
            return true;
        }

        if ($this->status !== ProkerAssignmentStatus::Ditetapkan) {
            return true;
        }

        if ($this->level === ProkerMemberLevel::BphProker || $this->assigned_by === 'external') {
            return true;
        }

        $proker = $this->relationLoaded('proker') ? $this->proker : $this->proker()->first();
        if (! $proker || ! $proker->is_self_plotting_open) {
            return true;
        }

        $periodId = $proker->period_id ?? Period::query()->where('is_active', true)->value('id');
        if (! $periodId) {
            return true;
        }

        $window = PlottingWindow::query()->where('period_id', $periodId)->first();

        return ! $window || $window->isAnnounced();
    }

    public function scopeVisibleToParticipant(Builder $query, ?User $viewer = null): Builder
    {
        if ($viewer && ($viewer->isAdmin() || $viewer->isBphUmum())) {
            return $query;
        }

        $unfinalizedPeriodIds = PlottingWindow::query()
            ->where('is_finalized', false)
            ->pluck('period_id')
            ->all();

        if ($unfinalizedPeriodIds === []) {
            return $query;
        }

        $activePeriodId = Period::query()->where('is_active', true)->value('id');
        $activeIsUnfinalized = $activePeriodId !== null && in_array($activePeriodId, $unfinalizedPeriodIds, true);

        return $query->where(function (Builder $outer) use ($unfinalizedPeriodIds, $activeIsUnfinalized): void {
            $outer->where('status', '!=', ProkerAssignmentStatus::Ditetapkan->value)
                ->orWhere('level', ProkerMemberLevel::BphProker->value)
                ->orWhere('assigned_by', 'external')
                ->orWhereHas('proker', function (Builder $pq) use ($unfinalizedPeriodIds, $activeIsUnfinalized): void {
                    $pq->where('is_self_plotting_open', false)
                        ->orWhere(function (Builder $periodSub) use ($unfinalizedPeriodIds, $activeIsUnfinalized): void {
                            $periodSub->whereNotIn('period_id', $unfinalizedPeriodIds);
                            if (! $activeIsUnfinalized) {
                                $periodSub->orWhereNull('period_id');
                            }
                        });
                });
        });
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
