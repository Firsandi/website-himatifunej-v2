<?php

namespace App\Services;

use App\Enums\DivisionPosition;
use App\Models\Period;
use App\Models\PeriodUser;
use Illuminate\Support\Collection;

class PengurusService
{
    /**
     * Get available periods for frontpage directory (from 2023/2024 onwards), ordered newest to oldest.
     *
     * @return Collection<int, Period>
     */
    public function getAvailablePeriods(): Collection
    {
        return Period::query()
            ->orderByDesc('is_active')
            ->orderByDesc('slug')
            ->get()
            ->filter(fn (Period $period): bool => ($period->startYear() ?? (int) $period->slug) >= 2023)
            ->values();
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
            ->whereHas('user', function ($q) use ($period): void {
                if ($period->is_active) {
                    $q->where('is_active', true);
                }
            })
            ->get();

        $sorted = $assignments
            ->map(function (PeriodUser $assignment): array {
                $position = $assignment->position ?? DivisionPosition::Anggota;
                $division = $assignment->division;
                $user = $assignment->user;
                $angkatan = $this->resolveAngkatan($user->year_entry, $user->nim);

                return [
                    'user_id' => $assignment->user_id,
                    'name' => $user->name,
                    'division' => $division?->name ?? 'Tanpa Divisi',
                    'division_logo' => $division?->logo,
                    'division_sort' => $division?->sort_order ?? 999,
                    'position' => $position->value,
                    'position_priority' => $position->priority(),
                    'angkatan' => $angkatan,
                    'position_sort' => $assignment->sort_order ?: $position->priority(),
                    'photo' => $assignment->photo ?: $user->photo,
                    'instagram' => $user->instagram,
                    'linkedin' => $user->linkedin,
                    'profile_video' => $assignment->profile_video ?: $user->profile_video,
                ];
            })
            ->sort(function (array $a, array $b): int {
                if ($a['division_sort'] !== $b['division_sort']) {
                    return $a['division_sort'] <=> $b['division_sort'];
                }

                if ($a['position_priority'] !== $b['position_priority']) {
                    return $a['position_priority'] <=> $b['position_priority'];
                }

                if ($a['angkatan'] !== $b['angkatan']) {
                    return $a['angkatan'] <=> $b['angkatan'];
                }

                if ($a['position_sort'] !== $b['position_sort']) {
                    return $a['position_sort'] <=> $b['position_sort'];
                }

                return strcasecmp($a['name'], $b['name']);
            })
            ->values()
            ->groupBy('division');

        return [
            'requested_year' => $period->slug,
            'data' => $sorted,
        ];
    }

    private function resolveAngkatan(mixed $yearEntry, ?string $nim): int
    {
        if (is_numeric($yearEntry) && (int) $yearEntry >= 2000) {
            return (int) $yearEntry;
        }

        if ($nim !== null && preg_match('/^([1-9]\d)\d{6,}$/', trim($nim), $matches)) {
            return 2000 + (int) $matches[1];
        }

        return 9999;
    }
}
