<?php

namespace Tests\Feature;

use App\Models\DoseLog;
use App\Models\JournalAlert;
use App\Models\User;
use App\Notifications\JournalUpdate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class JournalNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private User $patient;
    private User $caregiver;
    private string $records;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-05 08:00', 'Asia/Manila'));
        $this->patient = User::factory()->create(['role' => 'patient']);
        $this->caregiver = User::factory()->create(['role' => 'caregiver']);
        $this->records = '/api/patients/'.$this->patient->id.'/medications';
    }

    private function grantAccess(): void
    {
        $this->actingAs($this->patient)->postJson('/api/care-team', ['email' => $this->caregiver->email])->assertStatus(202);
        $id = $this->actingAs($this->caregiver)->getJson('/api/care-team/requests')->json('requests.0.id');
        if ($id) {
            $this->patchJson('/api/care-team/requests/'.$id)->assertNoContent();
        }
    }

    private function schedule(string $time = '08:10'): string
    {
        $id = $this->actingAs($this->caregiver)->postJson($this->records, [
            'name' => 'Sample item', 'dosage' => 'Sample amount', 'frequency' => 'Daily',
        ])->assertCreated()->json('id');
        $url = $this->records.'/'.$id;
        $this->postJson($url.'/schedules', [
            'scheduled_time' => $time, 'days_of_week' => [], 'start_date' => '2026-12-05', 'end_date' => null,
        ])->assertCreated();

        return $url;
    }

    public function test_each_role_gets_a_private_inbox_and_revocation_cancels_pending_caregiver_email(): void
    {
        Notification::fake();
        $this->getJson('/api/notifications')->assertUnauthorized();
        $this->grantAccess();
        $this->actingAs($this->patient)->postJson('/api/care-team', ['email' => $this->caregiver->email])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->schedule();
        $dose = DoseLog::firstOrFail();
        $path = '/api/doses/'.$dose->id;
        $this->actingAs($this->patient)->patchJson($path, ['status' => 'missed'])->assertNoContent();
        $this->patchJson($path, ['status' => 'missed'])->assertNoContent();
        $patientAlert = $this->getJson('/api/notifications')->assertJsonPath('unread', 1)
            ->assertJsonPath('entries.data.0.kind', 'plan')->json('entries.data.0.id');
        $this->actingAs($this->caregiver)->patchJson('/api/notifications/'.$patientAlert.'/read')->assertNotFound();
        $caregiverAlert = $this->getJson('/api/notifications')->assertJsonPath('unread', 2)
            ->assertJsonPath('entries.data.0.title', 'Dose marked missed')->json('entries.data.0.id');
        Notification::assertSentToTimes($this->caregiver, JournalUpdate::class, 2);
        Notification::assertSentToTimes($this->patient, JournalUpdate::class, 1);
        $queuedEmail = new JournalUpdate($caregiverAlert);
        $this->assertTrue($queuedEmail->shouldSend($this->caregiver, 'mail'));
        $this->patchJson('/api/notifications/'.$caregiverAlert.'/read')->assertNoContent();
        $this->getJson('/api/notifications')->assertJsonPath('unread', 1);
        $this->patchJson('/api/notifications/read-all')->assertNoContent();
        $this->getJson('/api/notifications')->assertJsonPath('unread', 0);
        $this->actingAs($this->patient)->getJson('/api/notifications')->assertJsonPath('unread', 1);
        $this->deleteJson('/api/care-team/'.$this->caregiver->id)->assertNoContent();
        $this->assertFalse($queuedEmail->shouldSend($this->caregiver, 'mail'));
        $this->actingAs($this->caregiver)->getJson('/api/notifications')->assertJsonCount(0, 'entries.data');
        $this->grantAccess();
        $this->actingAs($this->caregiver)->getJson('/api/notifications')->assertJsonCount(1, 'entries.data')
            ->assertJsonPath('entries.data.0.kind', 'access');
    }

    public function test_due_reminders_work_without_a_dashboard_visit_and_are_sent_once(): void
    {
        Notification::fake();
        $this->grantAccess();
        $this->schedule();
        $this->artisan('journal:remind')->assertSuccessful();
        $this->assertDatabaseMissing('journal_alerts', ['kind' => 'reminder']);
        $this->travel(10)->minutes();
        $this->artisan('journal:remind')->assertSuccessful();
        $this->artisan('journal:remind')->assertSuccessful();
        $this->assertSame(1, JournalAlert::where('kind', 'reminder')->count());
        $this->travel(12)->days();
        $this->artisan('journal:remind')->assertSuccessful();
        $this->assertSame(2, JournalAlert::where('kind', 'reminder')->count());
        Notification::assertSentToTimes($this->patient, JournalUpdate::class, 3);
        $this->travel(1)->day();
        $today = DoseLog::where('due_date', '2026-12-18')->firstOrFail();
        $this->actingAs($this->patient)->patchJson('/api/doses/'.$today->id, ['status' => 'taken'])->assertNoContent();
        $this->artisan('journal:remind')->assertSuccessful();
        $this->assertSame(2, JournalAlert::where('kind', 'reminder')->count());
    }

    public function test_patient_can_choose_the_catch_up_window_across_midnight(): void
    {
        Notification::fake();
        $this->grantAccess();
        $this->schedule('23:50');
        $url = '/api/notifications/preferences';
        $this->putJson($url, ['reminder_window' => 60])->assertForbidden();
        $this->actingAs($this->patient)->putJson($url, ['reminder_window' => 7])->assertUnprocessable();
        $this->travelTo(CarbonImmutable::parse('2026-12-06 00:10', 'Asia/Manila'));
        $this->artisan('journal:remind')->assertSuccessful();
        $this->assertDatabaseMissing('journal_alerts', ['kind' => 'reminder']);
        $this->putJson($url, ['reminder_window' => 30])->assertNoContent();
        $this->getJson('/api/notifications')->assertJsonPath('reminder_window', 30)->assertJsonPath('email_enabled', true);
        $this->artisan('journal:remind')->assertSuccessful();
        $this->artisan('journal:remind')->assertSuccessful();
        $this->assertSame(1, JournalAlert::where('kind', 'reminder')->count());
    }

    public function test_email_contains_a_sign_in_link_and_opt_out_preserves_in_app_updates(): void
    {
        $this->grantAccess();
        $this->schedule();
        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(3, $messages);
        $mail = $messages->last()->getOriginalMessage();
        $this->assertSame($this->patient->email, $mail->getTo()[0]->getAddress());
        $this->assertStringContainsString('/journal/notifications', $mail->getHtmlBody());
        $this->assertStringNotContainsString('Sample item', $mail->getHtmlBody());
        $this->actingAs($this->patient)->putJson('/api/notifications/preferences', ['email_enabled' => 'abc'])->assertUnprocessable();
        $this->putJson('/api/notifications/preferences', ['email_enabled' => false])->assertNoContent();
        $this->getJson('/api/notifications')->assertJsonPath('email_enabled', false);
        $this->travel(10)->minutes();
        $this->artisan('journal:remind')->assertSuccessful();
        $this->getJson('/api/notifications')->assertJsonPath('unread', 2);
        $this->assertCount(3, $messages);
    }

    public function test_database_worker_delivers_patient_mail_and_discards_the_revoked_caregivers_job(): void
    {
        config(['queue.default' => 'database']);
        $this->grantAccess();
        $this->schedule();
        $this->assertDatabaseCount('jobs', 3);
        $this->actingAs($this->patient)->deleteJson('/api/care-team/'.$this->caregiver->id)->assertNoContent();
        $this->artisan('queue:work', ['database', '--stop-when-empty' => true, '--sleep' => 0, '--tries' => 1])->assertSuccessful();
        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $this->assertSame($this->patient->email, $messages->first()->getOriginalMessage()->getTo()[0]->getAddress());
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    public function test_medication_reads_and_printed_plan_enforce_access_and_exclude_removed_records(): void
    {
        $this->grantAccess();
        $url = $this->schedule();
        $plan = '/plans/'.$this->patient->id;
        $this->getJson($url)->assertOk()->assertJsonPath('schedules.0.scheduled_time', '08:10');
        $this->actingAs($this->patient)->getJson($this->records)->assertJsonCount(1);
        $this->withoutVite()->get($plan)->assertOk()->assertSeeText('Medication plan')->assertSeeText('Sample item');
        $this->actingAs(User::factory()->create())->get($plan)->assertForbidden();
        $this->getJson($url)->assertForbidden();
        $this->actingAs($this->caregiver)->get($plan)->assertOk();
        $this->deleteJson($url)->assertNoContent();
        $this->getJson($url)->assertNotFound();
        $this->getJson($this->records)->assertJsonCount(0);
        $this->get($plan)->assertDontSeeText('Sample item');
    }
}
