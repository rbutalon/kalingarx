<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\CareRequestReceived;
use App\Notifications\JournalPasswordReset;
use App\Notifications\JournalUpdate;
use App\Notifications\VerifyCaregiverEmail;
use Tests\TestCase;

class NotificationEmailTest extends TestCase
{
    public function test_all_emails_keep_their_action_in_html_and_plain_text(): void
    {
        $user = new User(['email' => 'sample@example.test']);
        $user->id = 42;

        foreach ([
            new VerifyCaregiverEmail,
            new JournalPasswordReset(str_repeat('a', 64)),
            new CareRequestReceived(1),
            new JournalUpdate(1),
        ] as $notification) {
            $mail = $notification->toMail($user);
            $html = (string) $mail->render();
            $text = view($mail->view['text'], $mail->data())->render();

            $this->assertStringContainsString('#214c3e', $html);
            $this->assertStringContainsString('href="'.e($mail->actionUrl).'"', $html);
            $this->assertStringContainsString($mail->actionText, $html);
            $this->assertStringContainsString($mail->actionUrl, $text);
            $this->assertStringContainsString($mail->actionText, $text);
        }
    }
}
