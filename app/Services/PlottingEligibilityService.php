<?php

namespace App\Services;

use App\Enums\DivisionPosition;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\UserRole;
use App\Models\Period;
use App\Models\Proker;
use App\Models\ProkerUser;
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

        return $pengurus
            ->filter(function (User $user) use ($period): bool {
                if ($user->isBphUmum($period)) {
                    return false;
                }

                if ($user->isLateEntrySecondPeriod($period)) {
                    return false;
                }

                return $user->tenureInPeriod($period) <= 2;
            })
            ->values();
    }

    /**
     * Get pengurus eligible for 2nd-period-only prokers (like COD):
     * Must be eligible AND in their 2nd period of kepengurusan (tenureInPeriod === 2).
     *
     * @return Collection<int, User>
     */
    public function eligibleSecondPeriodUsers(?Period $period): Collection
    {
        $eligible = $this->eligibleUsers($period);

        return $eligible
            ->filter(fn (User $user): bool => $user->tenureInPeriod($period) === 2)
            ->values();
    }

    /**
     * Get pengurus eligible for BPH Proker (Ketua Pelaksana, Sekretaris, Bendahara):
     * - Proker reguler: pengurus aktif non-BPH Umum periode ke-1 dan ke-2 (termasuk pengurus masuk angkatan ke-2 yang khusus Ketupel 1 proker).
     * - Proker khusus periode ke-2 (allowed_year_entry): khusus periode ke-2.
     *
     * @return Collection<int, User>
     */
    public function eligibleBphProkerUsers(?Period $period, ?Proker $proker = null): Collection
    {
        if (! $period) {
            return collect();
        }

        return $this->periodPengurus($period)
            ->filter(function (User $user) use ($period, $proker): bool {
                if ($user->isBphUmum($period)) {
                    return false;
                }

                $tenure = $user->tenureInPeriod($period);
                if ($proker && $proker->allowed_year_entry) {
                    return $tenure === 2;
                }

                return $tenure <= 2;
            })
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
            return $this->eligibleSecondPeriodUsers($period);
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

        if ($tenure > 2) {
            return [
                'eligible' => false,
                'reason' => 'Kepanitiaan proker hanya untuk pengurus aktif periode ke-1 dan ke-2 (bukan periode ke-3/hampir demisioner).',
            ];
        }

        if ($user->isLateEntrySecondPeriod($period)) {
            return [
                'eligible' => false,
                'reason' => "{$user->name} merupakan pengurus angkatan senior (periode ke-2) yang bebas plotting reguler dan hanya ditunjuk sebagai Ketua Pelaksana pada 1 proker.",
            ];
        }

        return [
            'eligible' => true,
            'reason' => null,
        ];
    }

    /**
     * Check whether a user is eligible to be appointed as BPH Proker (Ketua Pelaksana, Sekretaris, Bendahara).
     * Pengurus periode ke-1 & ke-2 non-BPH Umum diperbolehkan; jika proker ditandai khusus periode ke-2
     * (mis. COD), tetap dibatasi khusus periode ke-2.
     * Pengurus yang baru masuk di tahun ke-2 kuliah dan kini berada di periode ke-2 (late-entry 2nd period)
     * otomatis hanya boleh ditunjuk sebagai Ketua Pelaksana pada maksimal 1 proker.
     *
     * @return array{eligible: bool, reason: ?string}
     */
    public function checkBphProkerEligibility(User $user, ?Period $period, ?Proker $proker = null, ?string $roleSlot = null): array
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

        if ($tenure > 2) {
            return [
                'eligible' => false,
                'reason' => 'Kepanitiaan proker hanya untuk pengurus aktif periode ke-1 dan ke-2 (bukan periode ke-3/hampir demisioner).',
            ];
        }

        if ($proker && $proker->allowed_year_entry && $tenure !== 2) {
            return [
                'eligible' => false,
                'reason' => "Jabatan BPH Proker pada {$proker->name} khusus untuk pengurus periode kedua (yang telah menjalani 1 periode sebelumnya).",
            ];
        }

        if ($user->isLateEntrySecondPeriod($period)) {
            if ($roleSlot !== null && $roleSlot !== 'ketua-panitia') {
                return [
                    'eligible' => false,
                    'reason' => "{$user->name} (pengurus angkatan senior periode ke-2) hanya dapat ditunjuk sebagai Ketua Pelaksana pada 1 proker.",
                ];
            }

            $existingOtherBphProker = ProkerUser::query()
                ->where('user_id', $user->id)
                ->where('level', ProkerMemberLevel::BphProker)
                ->where('status', ProkerAssignmentStatus::Ditetapkan)
                ->when($proker?->id, fn ($q) => $q->where('proker_id', '!=', $proker->id))
                ->whereHas('proker', function ($q) use ($period): void {
                    $q->where('status', true)
                        ->where(function ($sub) use ($period): void {
                            $sub->where('period_id', $period->id)->orWhereNull('period_id');
                        });
                })
                ->with('proker:id,name')
                ->first();

            if ($existingOtherBphProker) {
                $otherName = $existingOtherBphProker->proker?->name ?? 'proker lain';

                return [
                    'eligible' => false,
                    'reason' => "{$user->name} (pengurus angkatan senior periode ke-2) sudah menjadi Ketua Pelaksana di {$otherName} (maksimal 1 proker).",
                ];
            }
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
