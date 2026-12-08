<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Password;

class JournalPasswordReset extends ResetPassword implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function shouldSend($user): bool
    {
        return Password::tokenExists($user, $this->token);
    }

    protected function buildMailMessage($url): MailMessage
    {
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->view(['html' => 'mail.notice', 'text' => 'mail.notice-text'])
            ->subject('Reset your KalingaRx password')
            ->greeting('Reset your password')
            ->line('We received a request to change your KalingaRx password. Use the link below to choose a new one.')
            ->action('Reset password', $url)
            ->line("This link expires in {$minutes} minutes. If you didn’t request a reset, you can ignore this email.");
    }

    protected function resetUrl($notifiable)
    {
        $params = http_build_query(['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);

        return rtrim(config('app.frontend_url'), '/').'/reset-password#'.$params;
    }
}
