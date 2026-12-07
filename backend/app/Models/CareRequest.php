<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CareRequest extends Model
{
    protected $fillable = ['caregiver_id', 'patient_id', 'patient_email', 'from_patient'];
    protected $casts = ['from_patient' => 'boolean'];

    public function caregiver()
    {
        return $this->belongsTo(User::class, 'caregiver_id');
    }

    public function patient()
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function isIncomingFor(User $user): bool
    {
        return $this->from_patient ? $user->id === $this->caregiver_id : $user->id === $this->patient_id;
    }
}
