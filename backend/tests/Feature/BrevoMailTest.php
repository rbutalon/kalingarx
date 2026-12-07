<?php

namespace Tests\Feature;

use App\Models\JournalAlert;
use App\Models\User;
use App\Notifications\VerifyCaregiverEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class BrevoMailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'mail.default' => 'brevo',
            'mail.mailers.brevo.key' => 'local-test-key',
            'mail.mailers.brevo.from' => ['address' => 'sender@example.test', 'name' => 'KalingaRx'],
            'queue.default' => 'sync',
        ]);
        Http::preventStrayRequests();
    }

    public function test_verification_and_journal_notifications_use_the_brevo_api(): void
    {
        Http::fake(['https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => '<sample@example.test>'], 201)]);
        $caregiver = User::factory()->unverified()->create(['role' => 'caregiver']);
        $patient = User::factory()->create(['role' => 'patient']);
        $caregiver->notify(new VerifyCaregiverEmail);
        JournalAlert::deliver($patient, $patient->id, 'plan-example', 'plan', 'Schedule added', 'Private medication details');

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->hasHeader('api-key', 'local-test-key')
            && $request['sender'] === ['email' => 'sender@example.test', 'name' => 'KalingaRx']
            && $request['to'][0]['email'] === $caregiver->email
            && str_contains($request['htmlContent'], '/api/verify-caregiver/')
            && str_contains($request['textContent'], 'signature='));
        Http::assertSent(fn (Request $request) => $request['to'][0]['email'] === $patient->email
            && str_contains($request['htmlContent'], '/journal/notifications')
            && ! str_contains($request['htmlContent'], 'Private medication details'));
    }

    public function test_provider_failure_is_reported_to_the_worker(): void
    {
        Http::fake(['https://api.brevo.com/v3/smtp/email' => Http::response([], 401)]);
        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('Brevo rejected the email (HTTP 401).');
        User::factory()->unverified()->create(['role' => 'caregiver'])->notify(new VerifyCaregiverEmail);
    }
}
