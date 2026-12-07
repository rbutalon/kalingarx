<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DoseLog extends Model
{
    protected $casts = ['logged_at' => 'datetime'];

    public function patient()
    {
        return $this->belongsTo(User::class, 'patient_id');
    }
}
