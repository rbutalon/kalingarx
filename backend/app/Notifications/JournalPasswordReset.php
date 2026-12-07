<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Password;

class JournalPasswordReset extends ResetPassword implements ShouldQueue, ShouldBeEncrypted
{
    use Queueable;

    public function shouldSend($user): bool
    {
        return Password::tokenExists($user, $this->token);
    }

    protected function resetUrl($notifiable)
    {
        $params = http_build_query(['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);

        return rtrim(config('app.frontend_url'), '/').'/reset-password#'.$params;
    }
}
