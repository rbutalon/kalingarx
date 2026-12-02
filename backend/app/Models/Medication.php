<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Medication extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id', 'added_by', 'name', 'dosage', 'frequency',
        'notes', 'pill_count', 'refill_threshold', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function patient()
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function addedBy()
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    public function schedules()
    {
        return $this->hasMany(MedicationSchedule::class);
    }

    public function needsRefill(): bool
    {
        return $this->pill_count !== null
            && $this->refill_threshold !== null
            && $this->pill_count <= $this->refill_threshold;
    }
}
