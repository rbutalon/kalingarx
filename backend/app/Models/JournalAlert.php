<?php

namespace App\Models;

use App\Notifications\JournalUpdate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class JournalAlert extends Model
{
    protected $fillable = ['recipient_id', 'patient_id', 'event_key', 'kind', 'title', 'message'];

    protected $hidden = ['recipient_id', 'event_key', 'updated_at'];

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $query->where('recipient_id', $user->id);

        return $user->isPatient()
            ? $query->where('patient_id', $user->id)
            : $query->whereIn('patient_id', $user->patients()->select('users.id'));
    }

    public static function deliver(User $recipient, int $patientId, string $key, string $kind, string $title, string $message): void
    {
        $alert = static::firstOrCreate(
            ['recipient_id' => $recipient->id, 'event_key' => $key],
            ['patient_id' => $patientId, 'kind' => $kind, 'title' => $title, 'message' => $message],
        );

        if ($alert->wasRecentlyCreated && $recipient->email_alerts) {
            $recipient->notify(new JournalUpdate($alert->id));
        }
    }
}
