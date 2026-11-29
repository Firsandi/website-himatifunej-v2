<?php

namespace App\Services;

use App\Enums\DivisionPosition;
use App\Models\Period;
use App\Models\PeriodUser;
use Illuminate\Support\Collection;

class PengurusService
{
    /**
     * Get all periods ordered from newest to oldest.
     *
     * @return Collection<int, Period>
     */
    public function getAvailablePeriods(): Collection
    {
        return Period::query()
            ->orderByDesc('is_active')
            ->orderByDesc('slug')
            ->get();
    }

    /**
     * Get active period or fallback to the latest period.
     */
    public function getDefaultPeriod(): ?Period
    {
        return Period::query()
            ->orderByDesc('is_active')
            ->orderByDesc('slug')
            ->first();
    }

    /**
     * Get grouped pengurus members for a specific period slug (e.g. "2025").
     *
     * @return array{requested_year: string, data: Collection}
     */
    public function byPeriodSlug(string $periodSlug): array
    {
        $period = Period::query()->where('slug', $periodSlug)->first();

        if (! $period) {
            return [
                'requested_year' => $periodSlug,
                'data' => collect(),
            ];
        }

        $assignments = PeriodUser::query()
            ->with(['user', 'division'])
            ->where('period_id', $period->id)
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->get();

        $sorted = $assignments
            ->map(function (PeriodUser $assignment): array {
                $position = $assignment->position ?? DivisionPosition::Anggota;
                $division = $assignment->division;

                return [
                    'user_id' => $assignment->user_id,
                    'name' => $assignment->user->name,
                    'division' => $division?->name ?? 'Tanpa Divisi',
                    'division_logo' => $division?->logo,
                    'division_sort' => $division?->sort_order ?? 999,
                    'position' => $position->value,
                    'position_sort' => $assignment->sort_order ?: $position->priority(),
                    'photo' => $assignment->user->photo,
                    'instagram' => $assignment->user->instagram,
                    'linkedin' => $assignment->user->linkedin,
                    'profile_video' => $assignment->user->profile_video,
                ];
            })
            ->sort(function (array $a, array $b): int {
                if ($a['division_sort'] !== $b['division_sort']) {
                    return $a['division_sort'] <=> $b['division_sort'];
                }

                return $a['position_sort'] <=> $b['position_sort'];
            })
            ->groupBy('division');

        return [
            'requested_year' => $period->slug,
            'data' => $sorted,
        ];
    }
}
