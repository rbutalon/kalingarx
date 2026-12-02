<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DoseLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'schedule_id', 'patient_id', 'due_date', 'due_time',
        'status', 'logged_at', 'logged_by', 'notes',
    ];

    protected $casts = [
        'due_date' => 'date',
        'logged_at' => 'datetime',
    ];

    public function schedule()
    {
        return $this->belongsTo(MedicationSchedule::class, 'schedule_id');
    }

    public function patient()
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function loggedBy()
    {
        return $this->belongsTo(User::class, 'logged_by');
    }

    public function markAsTaken(User $user): void
    {
        $this->update(['status' => 'taken', 'logged_at' => now(), 'logged_by' => $user->id]);
    }

    public function markAsMissed(User $user): void
    {
        $this->update(['status' => 'missed', 'logged_at' => now(), 'logged_by' => $user->id]);
    }
}