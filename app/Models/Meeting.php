<?php

namespace App\Models;

use App\Enums\DivisionPosition;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class Meeting extends Model
{
    public const array SCOPES = [
        'all_pengurus' => 'Rapat Besar (Semua Pengurus)',
        'bph_umum' => 'Rapat BPH Umum',
        'division' => 'Rapat Divisi / Subdivisi',
        'proker' => 'Rapat Kepanitiaan Proker',
    ];

    public const array LOCATION_TYPES = [
        'offline' => 'Offline (Tatap Muka)',
        'online' => 'Online (Google Meet / Zoom)',
        'hybrid' => 'Hybrid (Ruangan + Online)',
    ];

    protected $fillable = [
        'title',
        'scope',
        'division_id',
        'proker_id',
        'created_by',
        'scheduled_at',
        'ends_at',
        'location_type',
        'location',
        'meeting_url',
        'agenda',
        'notulensi_url',
        'reminded_24h_at',
        'reminded_1h_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'ends_at' => 'datetime',
            'reminded_24h_at' => 'datetime',
            'reminded_1h_at' => 'datetime',
        ];
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function proker(): BelongsTo
    {
        return $this->belongsTo(Proker::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeLabel(): string
    {
        return match ($this->scope) {
            'bph_umum' => 'Rapat BPH Umum',
            'division' => 'Divisi: '.($this->division?->name ?? 'Divisi'),
            'proker' => 'Proker: '.($this->proker?->name ?? 'Proker'),
            default => 'Rapat Besar HIMATIF',
        };
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('scheduled_at', '>=', now()->subHours(2))
            ->orderBy('scheduled_at');
    }

    public function isVisibleTo(User $user): bool
    {
        if ($user->isAdmin() || $user->isBphUmum()) {
            return true;
        }

        $activeAssignment = $user->activePeriodAssignment();
        $isActivePengurus = $user->isPengurus()
            && $activeAssignment !== null
            && $activeAssignment->position !== DivisionPosition::Demisioner;

        return match ($this->scope) {
            'all_pengurus' => $isActivePengurus,
            'bph_umum' => $user->isBphUmum(),
            'division' => $isActivePengurus
                && $this->division_id !== null
                && (int) $activeAssignment->division_id === (int) $this->division_id,
            'proker' => $this->proker_id !== null
                && (! $user->isExternal() || (bool) $this->proker?->status)
                && $user->prokerAssignments()
                    ->where('proker_id', $this->proker_id)
                    ->where('status', ProkerAssignmentStatus::Ditetapkan)
                    ->visibleToParticipant($user)
                    ->exists(),
            default => false,
        };
    }

    public function canBeManagedBy(User $user): bool
    {
        if ($user->isAdmin() || $user->isBphUmum()) {
            return true;
        }

        return $this->scope === 'proker'
            && $this->proker !== null
            && in_array((int) $this->proker_id, $user->managedBphProkerIds(), true);
    }

    /**
     * Resolve all active users who should receive notifications/reminders for this meeting.
     *
     * @return Collection<int, User>
     */
    public function resolveParticipants(): Collection
    {
        $activePeriod = Period::query()->where('is_active', true)->first();

        return match ($this->scope) {
            'bph_umum' => User::query()
                ->where('is_active', true)
                ->where('role', UserRole::Pengurus)
                ->whereHas('periodAssignments', function ($query) use ($activePeriod): void {
                    $query->when($activePeriod, fn ($q) => $q->where('period_id', $activePeriod->id))
                        ->whereIn('position', [
                            DivisionPosition::KetuaUmum->value,
                            DivisionPosition::Sekretaris->value,
                            DivisionPosition::Bendahara->value,
                            DivisionPosition::KepalaDivisi->value,
                            DivisionPosition::KepalaSubdivisi->value,
                        ]);
                })
                ->get(),

            'division' => $this->division_id
                ? User::query()
                    ->where('is_active', true)
                    ->where('role', UserRole::Pengurus)
                    ->whereHas('periodAssignments', function ($query) use ($activePeriod): void {
                        $query->when($activePeriod, fn ($q) => $q->where('period_id', $activePeriod->id))
                            ->where('division_id', $this->division_id);
                    })
                    ->get()
                : collect(),

            'proker' => $this->proker_id
                ? User::query()
                    ->where('is_active', true)
                    ->whereHas('prokerAssignments', function ($query): void {
                        $query->where('proker_id', $this->proker_id)
                            ->where('status', ProkerAssignmentStatus::Ditetapkan)
                            ->visibleToParticipant(null);
                    })
                    ->get()
                : collect(),

            default => User::query()
                ->where('is_active', true)
                ->where('role', UserRole::Pengurus)
                ->whereHas('periodAssignments', function ($query) use ($activePeriod): void {
                    $query->when($activePeriod, fn ($q) => $q->where('period_id', $activePeriod->id));
                })
                ->get(),
        };
    }
}
