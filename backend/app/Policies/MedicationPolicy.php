<?php

namespace App\Policies;

use App\Models\User;

class MedicationPolicy
{
    public function manage(User $user, User $patient): bool
    {
        return $user->isCaregiver() && $patient->isPatient() && $user->patients()->whereKey($patient->id)->exists();
    }

    public function viewJournal(User $user, User $patient): bool
    {
        return ($user->isPatient() && $user->is($patient)) || $this->manage($user, $patient);
    }
}
