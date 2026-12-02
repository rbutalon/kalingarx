<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicationSchedule extends Model
{
    protected $fillable = ['scheduled_time', 'days_of_week', 'start_date', 'end_date', 'is_active', 'generated_until'];

    protected $casts = ['days_of_week' => 'array', 'is_active' => 'boolean'];

    public function medication()
    {
        return $this->belongsTo(Medication::class);
    }

    public function doseLogs()
    {
        return $this->hasMany(DoseLog::class, 'schedule_id');
    }
}
