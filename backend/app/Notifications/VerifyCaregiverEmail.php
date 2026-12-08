<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;

class VerifyCaregiverEmail extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->view(['html' => 'mail.notice', 'text' => 'mail.notice-text'])
            ->subject('Verify your KalingaRx caregiver email')
            ->greeting('Verify your email')
            ->line('Confirm your email address to start connecting with patients on KalingaRx.')
            ->action('Verify email', $url)
            ->line('This link expires in one hour. If you didn’t create a caregiver account, you can ignore this email.');
    }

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
