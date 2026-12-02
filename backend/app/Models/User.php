<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'phone'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }

    // If this user is a caregiver: patients they manage
    public function patients()
    {
        return $this->belongsToMany(User::class, 'caregiver_patient', 'caregiver_id', 'patient_id')
                    ->withTimestamps();
    }

    // If this user is a patient: caregivers managing them
    public function caregivers()
    {
        return $this->belongsToMany(User::class, 'caregiver_patient', 'patient_id', 'caregiver_id')
                    ->withTimestamps();
    }

    public function medications()
    {
        return $this->hasMany(Medication::class, 'patient_id');
    }

    public function doseLogs()
    {
        return $this->hasMany(DoseLog::class, 'patient_id');
    }

    public function isCaregiver(): bool
    {
        return $this->role === 'caregiver';
    }

    public function isPatient(): bool
    {
        return $this->role === 'patient';
    }
}
