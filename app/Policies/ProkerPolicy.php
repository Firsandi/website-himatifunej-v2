<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Proker;
use App\Models\User;

class ProkerPolicy
{
    public function view(User $user, Proker $proker): bool
    {
        return $this->update($user, $proker);
    }

    public function update(User $user, Proker $proker): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        if ($proker->prokerUsers()->where('user_id', $user->id)->exists()) {
            return true;
        }

        if ($proker->division_id) {
            return $user->periodAssignments()
                ->where('division_id', $proker->division_id)
                ->exists();
        }

        return false;
    }
}
