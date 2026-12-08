<?php

namespace App\Notifications;

use App\Models\JournalAlert;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class JournalUpdate extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $alertId)
    {
        $this->afterCommit();
    }

    public function via(User $user): array
    {
        return ['mail'];
    }

    public function shouldSend(User $user, string $channel): bool
    {
        return $user->email_alerts && JournalAlert::visibleTo($user)->whereKey($this->alertId)->exists();
    }

    public function toMail(User $user): MailMessage
    {
        return (new MailMessage)
            ->view(['html' => 'mail.notice', 'text' => 'mail.notice-text'])
            ->greeting('Your journal has an update')
            ->subject('You have a KalingaRx journal update')
            ->line('There is a new update in your medication journal. Sign in to view the details.')
            ->action('View notifications', rtrim(config('app.frontend_url'), '/').'/journal/notifications');
    }
}
