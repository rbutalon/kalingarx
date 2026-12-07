<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\JournalPasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_journal_recovery_uses_the_frontend_and_a_single_use_token(): void
    {
        $user = User::factory()->create();
        $this->postJson('/api/forgot-password', ['email' => 'unknown@example.test'])->assertStatus(202);
        $this->postJson('/api/forgot-password', ['email' => $user->email])->assertStatus(202);
        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $body = $messages->first()->getOriginalMessage()->getTextBody();
        $this->assertStringContainsString(config('app.frontend_url').'/reset-password#', $body);
        preg_match('/#token=([a-z0-9]+)/', $body, $match);
        $fields = ['token' => $match[1], 'email' => $user->email, 'password' => 'updated-password', 'password_confirmation' => 'updated-password'];
        $this->postJson('/api/reset-password', $fields)->assertNoContent();
        $this->assertTrue(Hash::check('updated-password', $user->fresh()->password));
        $this->postJson('/api/reset-password', $fields)->assertUnprocessable();
    }

    public function test_expired_journal_link_is_rejected(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->postJson('/api/forgot-password', ['email' => $user->email])->assertStatus(202);
        $link = Notification::sent($user, JournalPasswordReset::class)->sole();
        $this->travel(61)->minutes();
        $this->postJson('/api/reset-password', [
            'token' => $link->token, 'email' => $user->email,
            'password' => 'updated-password', 'password_confirmation' => 'updated-password',
        ])->assertUnprocessable();
    }

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });
    }
}
