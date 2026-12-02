<?php

namespace App\Policies;

use App\Models\DoseLog;
use App\Models\User;

class DoseLogPolicy
{
    public function update(User $user, DoseLog $dose): bool
    {
        return $user->isPatient() && $user->id === $dose->patient_id;
    }
}
