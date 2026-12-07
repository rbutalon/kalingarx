<?php

namespace App\Notifications;

use App\Models\CareRequest;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CareRequestReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $requestId)
    {
        $this->afterCommit();
    }

    public function via(User $user): array
    {
        return ['mail'];
    }

    public function shouldSend(User $user): bool
    {
        return $user->email_alerts && CareRequest::find($this->requestId)?->isIncomingFor($user);
    }

    public function toMail(User $user): MailMessage
    {
        return (new MailMessage)->subject('Review your KalingaRx care team request')
            ->line('A care team request is waiting for your decision.')
            ->action('Review request', rtrim(config('app.frontend_url'), '/').'/dashboard');
    }
}
