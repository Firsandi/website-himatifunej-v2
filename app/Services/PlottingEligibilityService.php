<?php

namespace App\Services;

use App\Enums\DivisionPosition;
use App\Enums\UserRole;
use App\Models\Period;
use App\Models\Proker;
use App\Models\User;
use Illuminate\Support\Collection;

class PlottingEligibilityService
{
    /**
     * Get all active pengurus assigned to the given period (excluding Demisioner).
     *
     * @return Collection<int, User>
     */
    public function periodPengurus(?Period $period): Collection
    {
        if (! $period) {
            return collect();
        }

        return User::query()
            ->where('is_active', true)
            ->where('role', UserRole::Pengurus)
            ->whereHas('periodAssignments', function ($query) use ($period): void {
                $query->where('period_id', $period->id)
                    ->where(function ($q): void {
                        $q->whereNull('position')
                            ->orWhere('position', '!=', DivisionPosition::Demisioner->value);
                    });
            })
            ->with(['periodAssignments.division', 'periodAssignments.period'])
            ->orderBy('name')
            ->get();
    }

    /**
     * Automatically determine the 2 newest cohorts (angkatan) among active pengurus in the period.
     *
     * @return array<int, int>
     */
    public function latestTwoCohorts(?Period $period): array
    {
        return $this->periodPengurus($period)
            ->map(fn (User $user): ?int => $user->resolvedYearEntry())
            ->filter()
            ->unique()
            ->sortDesc()
            ->take(2)
            ->values()
            ->all();
    }

    /**
     * Determine the 2nd-year pengurus cohort for the given period.
     * Example: period 2025/2026 (startYear 2025) -> 2nd-year cohort is 2024.
     * Example: period 2026/2027 (startYear 2026) -> 2nd-year cohort is 2025.
     */
    public function secondYearCohort(?Period $period): ?int
    {
        $startYear = $period?->startYear() ?? (int) now()->year;

        return $startYear - 1;
    }

    /**
     * Get pengurus eligible for general proker plotting/committee:
     * - Active pengurus assigned to the period (not Demisioner)
     * - Not BPH Umum (Ketua Umum, Sekretaris, Bendahara, Kadiv, Kasubdiv)
     * - From the 2 newest cohorts automatically (when cohort data exists)
     *
     * @return Collection<int, User>
     */
    public function eligibleUsers(?Period $period): Collection
    {
        if (! $period) {
            return collect();
        }

        $pengurus = $this->periodPengurus($period);
        $latestCohorts = $pengurus
            ->map(fn (User $user): ?int => $user->resolvedYearEntry())
            ->filter()
            ->unique()
            ->sortDesc()
            ->take(2)
            ->values()
            ->all();

        return $pengurus
            ->filter(function (User $user) use ($period, $latestCohorts): bool {
                if ($user->isBphUmum($period)) {
                    return false;
                }

                if ($user->tenureInPeriod($period) <= 2) {
                    return true;
                }

                if ($latestCohorts !== [] && in_array($user->resolvedYearEntry(), $latestCohorts, true)) {
                    return true;
                }

                return false;
            })
            ->values();
    }

    /**
     * Get pengurus eligible for BPH Proker (Ketua Pelaksana, Sekretaris, Bendahara)
     * and 2nd-period-only prokers (like COD):
     * Must be eligible AND in their 2nd period of kepengurusan (tenureInPeriod === 2).
     *
     * @return Collection<int, User>
     */
    public function eligibleBphProkerUsers(?Period $period): Collection
    {
        $eligible = $this->eligibleUsers($period);

        return $eligible
            ->filter(fn (User $user): bool => $user->tenureInPeriod($period) === 2)
            ->values();
    }

    /**
     * Get pengurus eligible for a specific proker (2nd-year only if proker is marked 2nd-year-only, e.g. COD).
     *
     * @return Collection<int, User>
     */
    public function eligibleUsersForProker(Proker $proker, ?Period $period): Collection
    {
        if ($proker->allowed_year_entry) {
            return $this->eligibleBphProkerUsers($period);
        }

        return $this->eligibleUsers($period);
    }

    /**
     * Check whether a specific user is eligible for general proker plotting/committee in the given period.
     *
     * @return array{eligible: bool, reason: ?string}
     */
    public function checkUserEligibility(User $user, ?Period $period): array
    {
        if (! $period) {
            return [
                'eligible' => false,
                'reason' => 'Periode kepengurusan aktif belum tersedia.',
            ];
        }

        if (! $user->is_active || ! $user->isPengurus()) {
            return [
                'eligible' => false,
                'reason' => 'Hanya pengurus aktif yang dapat mengikuti kepanitiaan program kerja.',
            ];
        }

        $assignment = $user->activePeriodAssignment($period);

        if (! $assignment || $assignment->position === DivisionPosition::Demisioner) {
            return [
                'eligible' => false,
                'reason' => "{$user->name} tidak terdaftar sebagai pengurus aktif pada periode {$period->name}.",
            ];
        }

        if ($user->isBphUmum($period)) {
            return [
                'eligible' => false,
                'reason' => "{$user->name} merupakan BPH Umum sehingga tidak diperkenankan merangkap kepanitiaan proker.",
            ];
        }

        $tenure = $user->tenureInPeriod($period);
        $latestCohorts = $this->latestTwoCohorts($period);
        $userCohort = $user->resolvedYearEntry();

        if ($tenure > 2 && ($latestCohorts === [] || ! in_array($userCohort, $latestCohorts, true))) {
            return [
                'eligible' => false,
                'reason' => 'Kepanitiaan proker hanya untuk pengurus aktif periode ke-1 dan ke-2 (bukan periode ke-3/hampir demisioner).',
            ];
        }

        return [
            'eligible' => true,
            'reason' => null,
        ];
    }

    /**
     * Check whether a user is eligible to be appointed as BPH Proker (Ketua Pelaksana, Sekretaris, Bendahara).
     *
     * @return array{eligible: bool, reason: ?string}
     */
    public function checkBphProkerEligibility(User $user, ?Period $period): array
    {
        $base = $this->checkUserEligibility($user, $period);
        if (! $base['eligible']) {
            return $base;
        }

        if ($user->tenureInPeriod($period) !== 2) {
            return [
                'eligible' => false,
                'reason' => 'Jabatan BPH Proker khusus untuk pengurus periode kedua (yang telah menjalani 1 periode sebelumnya).',
            ];
        }

        return [
            'eligible' => true,
            'reason' => null,
        ];
    }

    /**
     * Check whether a user is eligible for a specific proker (enforcing 2nd-period-only for prokers like COD).
     *
     * @return array{eligible: bool, reason: ?string}
     */
    public function checkProkerEligibility(User $user, Proker $proker, ?Period $period): array
    {
        $base = $this->checkUserEligibility($user, $period);
        if (! $base['eligible']) {
            return $base;
        }

        if ($proker->allowed_year_entry && $user->tenureInPeriod($period) !== 2) {
            return [
                'eligible' => false,
                'reason' => "Proker {$proker->name} khusus untuk pengurus periode kedua (yang telah menjalani 1 periode sebelumnya).",
            ];
        }

        return [
            'eligible' => true,
            'reason' => null,
        ];
    }
}
