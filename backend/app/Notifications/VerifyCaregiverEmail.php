<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\URL;

class VerifyCaregiverEmail extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    protected function verificationUrl($notifiable)
    {
        $path = URL::temporarySignedRoute('caregiver.verify', now()->addHour(), [
            'user' => $notifiable->id, 'hash' => sha1($notifiable->email),
        ], absolute: false);

        return rtrim(config('app.frontend_url'), '/').$path;
    }

    public function shouldSend(User $user): bool
    {
        return $user->isCaregiver() && ! $user->hasVerifiedEmail();
    }
}
