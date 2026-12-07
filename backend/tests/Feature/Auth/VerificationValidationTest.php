<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\JournalPasswordReset;
use App\Notifications\VerifyCaregiverEmail;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class VerificationValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_tokens_are_bound_to_the_account_and_replaced_by_new_tokens(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $old = Password::createToken($user);
        $current = Password::createToken($user);
        $fields = ['email' => $user->email, 'token' => $current, 'password' => 'new-password', 'password_confirmation' => 'new-password'];
        $this->postJson('/api/reset-password', [...$fields, 'email' => $other->email])->assertUnprocessable();
        $this->postJson('/api/reset-password', [...$fields, 'token' => $old])->assertUnprocessable();
        $this->postJson('/api/reset-password', [...$fields, 'token' => ['bad']])->assertUnprocessable();
        $this->postJson('/api/reset-password', [...$fields, 'password' => "bad\0password"])->assertUnprocessable();
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $this->assertTrue(Hash::check('password', $other->fresh()->password));
        $this->postJson('/api/reset-password', [...$fields, 'email' => strtoupper($user->email)])->assertNoContent();
        $this->postJson('/api/reset-password', $fields)->assertUnprocessable();
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertFalse((new JournalPasswordReset($current))->shouldSend($user->fresh()));
    }

    public function test_verification_links_reject_tampering_and_old_email_and_only_verify_once(): void
    {
        Event::fake([Verified::class]);
        $user = User::factory()->unverified()->create(['role' => 'caregiver']);
        $notification = new VerifyCaregiverEmail;
        $link = $notification->toMail($user)->actionUrl;
        $path = parse_url($link, PHP_URL_PATH).'?'.parse_url($link, PHP_URL_QUERY);
        $this->withoutVite()->get($path.'x')->assertForbidden()->assertSeeText('This verification link is invalid or expired.');
        $this->getJson($path.'x')->assertForbidden()->assertJsonStructure(['message']);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->get($path)->assertRedirect();
        $this->get($path)->assertRedirect();
        Event::assertDispatchedTimes(Verified::class, 1);
        $this->assertFalse($notification->shouldSend($user->fresh()));
        $user->refresh()->forceFill(['email' => 'changed@example.test', 'email_verified_at' => null])->save();
        $this->get($path)->assertForbidden()->assertSeeText('This verification link is invalid or expired.');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_verification_resend_is_limited_without_consuming_other_actions_limits(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create(['role' => 'caregiver']);
        $this->actingAs($user)->postJson('/api/care-team', ['email' => 'patient@example.test'])->assertForbidden();
        $this->postJson('/api/caregiver/verification')->assertNoContent();
        $this->postJson('/api/caregiver/verification')->assertTooManyRequests()->assertHeader('Retry-After');
        $this->postJson('/email/verification-notification')->assertTooManyRequests();
        Notification::assertSentToTimes($user, VerifyCaregiverEmail::class, 1);
        $this->travel(61)->seconds();
        $this->postJson('/api/caregiver/verification')->assertNoContent();
        Notification::assertSentToTimes($user, VerifyCaregiverEmail::class, 2);
    }

    public function test_password_recovery_uses_generic_responses_and_shared_web_api_limits(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->postJson('/api/forgot-password', ['email' => strtoupper($user->email)])->assertStatus(202);
        $this->postJson('/api/forgot-password', ['email' => $user->email])->assertStatus(202);
        Notification::assertSentToTimes($user, JournalPasswordReset::class, 1);
        $this->post('/forgot-password', ['email' => 'unknown@example.test'])->assertRedirect()->assertSessionHasNoErrors();
        $unknownMessage = session('status');
        $this->post('/forgot-password', ['email' => $user->email])->assertRedirect()->assertSessionHas('status', $unknownMessage);
        $this->postJson('/api/forgot-password', ['email' => 'unknown@example.test'])->assertStatus(202);
        $this->postJson('/api/forgot-password', ['email' => 'unknown@example.test'])->assertTooManyRequests();
        $this->post('/forgot-password', ['email' => $user->email])->assertTooManyRequests();
    }

    public function test_login_attempt_limit_and_reset_attempt_limit_are_enforced(): void
    {
        $user = User::factory()->create();
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])->assertUnprocessable();
        }
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertUnprocessable();
        $this->assertGuest();
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson('/api/reset-password', [])->assertUnprocessable();
        }
        $this->postJson('/api/reset-password', [])->assertTooManyRequests();
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_queued_mail_is_discarded_after_verification_or_reset_token_replacement(): void
    {
        config(['queue.default' => 'database']);
        $user = User::factory()->unverified()->create(['role' => 'caregiver']);
        $user->notify(new VerifyCaregiverEmail);
        $user->markEmailAsVerified();
        $token = Password::createToken($user);
        $user->notify(new JournalPasswordReset($token));
        Password::createToken($user);
        $this->assertDatabaseCount('jobs', 2);

        $this->artisan('queue:work', ['database', '--stop-when-empty' => true, '--sleep' => 0, '--tries' => 1])->assertSuccessful();
        $this->assertCount(0, Mail::mailer('array')->getSymfonyTransport()->messages());
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    public function test_verification_expiration_does_not_mark_the_user_verified(): void
    {
        $user = User::factory()->unverified()->create(['role' => 'caregiver']);
        $link = (new VerifyCaregiverEmail)->toMail($user)->actionUrl;
        $path = parse_url($link, PHP_URL_PATH).'?'.parse_url($link, PHP_URL_QUERY);
        $this->travel(61)->minutes();
        $this->getJson($path)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }
}
