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
        return (new MailMessage)
            ->view(['html' => 'mail.notice', 'text' => 'mail.notice-text'])
            ->greeting('Care team request')
            ->subject('Review your KalingaRx care team request')
            ->line('Someone wants to connect with you on KalingaRx. Review the request and accept only if you recognize them.')
            ->action('Review request', rtrim(config('app.frontend_url'), '/').'/dashboard');
    }
}
