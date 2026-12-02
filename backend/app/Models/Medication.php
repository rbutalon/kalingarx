<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Medication extends Model
{
    protected $fillable = ['patient_id', 'name', 'dosage', 'frequency', 'notes', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function schedules()
    {
        return $this->hasMany(MedicationSchedule::class);
    }
}
