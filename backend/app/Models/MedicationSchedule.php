<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class MedicationSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'medication_id', 'scheduled_time', 'days_of_week',
        'start_date', 'end_date', 'is_active',
    ];

    protected $casts = [
        'days_of_week' => 'array',
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function medication()
    {
        return $this->belongsTo(Medication::class);
    }

    public function doseLogs()
    {
        return $this->hasMany(DoseLog::class, 'schedule_id');
    }

    // Check if this schedule applies to a given day
    public function appliesOn(\Carbon\Carbon $date): bool
    {
        if ($this->days_of_week === null) return true; // daily
        return in_array(strtolower($date->format('D')), $this->days_of_week);
    }
}