<?php

namespace App\Policies;

use App\Enums\DivisionPosition;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\UserRole;
use App\Models\Period;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\User;

class ProkerPolicy
{
    public function view(User $user, Proker $proker): bool
    {
        if ($user->role === UserRole::Admin || $user->isBphUmum()) {
            return true;
        }

        if ($user->isExternal() && ! $proker->status) {
            return false;
        }

        if ($proker->prokerUsers()
            ->where('user_id', $user->id)
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->visibleToParticipant($user)
            ->exists()) {
            return true;
        }

        if ($proker->division_id) {
            return $user->periodAssignments()
                ->where('division_id', $proker->division_id)
                ->where('position', '!=', DivisionPosition::Demisioner->value)
                ->when($proker->period_id, fn ($q) => $q->where('period_id', $proker->period_id))
                ->exists();
        }

        return false;
    }

    private function isPastPeriodProker(Proker $proker): bool
    {
        if (! $proker->period_id) {
            return false;
        }

        $activePeriodId = Period::query()->where('is_active', true)->value('id');

        return $activePeriodId !== null && (int) $proker->period_id !== (int) $activePeriodId;
    }

    public function update(User $user, Proker $proker): bool
    {
        if ($user->role === UserRole::Admin || $user->isBphUmum()) {
            return true;
        }

        if ($user->isExternal() || $this->isPastPeriodProker($proker)) {
            return false;
        }

        $membership = $user->officialProkerMembership($proker);

        if ($membership && $membership->level === ProkerMemberLevel::BphProker) {
            return true;
        }

        if ($proker->division_id) {
            return $user->periodAssignments()
                ->where('division_id', $proker->division_id)
                ->where('position', '!=', DivisionPosition::Demisioner->value)
                ->when($proker->period_id, fn ($q) => $q->where('period_id', $proker->period_id))
                ->exists();
        }

        return false;
    }

    public function updateTimeline(User $user, Proker $proker): bool
    {
        if ($user->isExternal()) {
            return false;
        }

        if ($this->update($user, $proker)) {
            return true;
        }

        if ($this->isPastPeriodProker($proker)) {
            return false;
        }

        return $user->isCoInProker($proker);
    }

    public function manageCommittee(User $user, Proker $proker): bool
    {
        if ($user->role === UserRole::Admin || $user->isBphUmum()) {
            return true;
        }

        if ($this->isPastPeriodProker($proker)) {
            return false;
        }

        return $user->isBphProker($proker) && $proker->allowsBphProkerCommitteeManagement();
    }

    public function manageJobdesk(User $user, Proker $proker, ?int $prokerDivisionId = null): bool
    {
        // Admin, BPH Umum, dan Ketua Pelaksana memiliki wewenang penuh mengelola jobdesk seluruh divisi
        if ($user->role === UserRole::Admin || $user->isBphUmum()) {
            return true;
        }

        if ($this->isPastPeriodProker($proker)) {
            return false;
        }

        if ($user->isKetuaPanitia($proker)) {
            return true;
        }

        // Sekretaris & Bendahara dapat mengelola jobdesk divisinya sendiri & seluruh SIE panitia,
        // tetapi TIDAK dapat memberi/mengubah jobdesk Ketua Panitia atau jabatan BPH Proker lain.
        $membership = $user->officialProkerMembership($proker);
        if ($membership && $membership->level === ProkerMemberLevel::BphProker) {
            if ($prokerDivisionId === null) {
                return true;
            }

            if ((int) $membership->proker_division_id === $prokerDivisionId) {
                return true;
            }

            $targetDivision = ProkerDivision::query()->find($prokerDivisionId);

            return $targetDivision !== null && ! $targetDivision->is_bph_proker;
        }

        return $user->isCoInProker($proker, $prokerDivisionId);
    }

    public function submitJobdesk(User $user, Proker $proker, ?int $prokerDivisionId = null): bool
    {
        if ($user->role === UserRole::Admin || $user->isBphUmum()) {
            return true;
        }

        if ($this->isPastPeriodProker($proker)) {
            return false;
        }

        if ($user->isExternal() && ! $proker->status) {
            return false;
        }

        if ($this->manageJobdesk($user, $proker, $prokerDivisionId)) {
            return true;
        }

        $membership = $user->officialProkerMembership($proker);
        if (! $membership) {
            return false;
        }

        return $prokerDivisionId === null || (int) $membership->proker_division_id === $prokerDivisionId;
    }
}
