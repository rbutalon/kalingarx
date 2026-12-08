<?php

namespace Tests\Feature;

use App\Models\CareRequest;
use App\Models\DoseLog;
use App\Models\JournalAlert;
use App\Models\User;
use App\Notifications\CareRequestReceived;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ControllerWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_invitations_require_a_verified_caregiver_and_keep_recipient_details(): void
    {
        Notification::fake();
        $patient = User::factory()->create(['role' => 'patient']);
        $caregiver = User::factory()->create(['role' => 'caregiver', 'email_verified_at' => null]);

        $this->actingAs($patient)->postJson('/api/care-team', ['caregiver_id' => $caregiver->id])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $caregiver->markEmailAsVerified();
        $this->postJson('/api/care-team', ['email' => strtoupper($caregiver->email)])->assertStatus(202);
        $this->postJson('/api/care-team', ['caregiver_id' => $caregiver->id])->assertUnprocessable();
        $this->assertDatabaseCount('care_requests', 1);
        Notification::assertSentToTimes($caregiver, CareRequestReceived::class, 1);
        $this->getJson('/api/care-team/requests')->assertJsonPath('requests.0.name', $caregiver->name)
            ->assertJsonPath('requests.0.incoming', false);
        $this->actingAs($caregiver)->getJson('/api/care-team/requests')
            ->assertJsonPath('requests.0.name', $patient->name)->assertJsonPath('requests.0.incoming', true);
        $this->patchJson('/api/care-team/requests/'.CareRequest::sole()->id)->assertNoContent();
        $this->assertDatabaseHas('caregiver_patient', ['patient_id' => $patient->id, 'caregiver_id' => $caregiver->id]);
    }

    public function test_resending_a_request_links_a_patient_who_registered_later_only_once(): void
    {
        Notification::fake();
        $caregiver = User::factory()->create(['role' => 'caregiver']);
        $email = 'later@example.test';
        $requestId = CareRequest::create([
            'caregiver_id' => $caregiver->id,
            'patient_email' => $email,
            'from_patient' => false,
        ])->id;
        Notification::assertNothingSent();

        $patient = User::factory()->create(['role' => 'patient', 'email' => $email]);
        $this->actingAs($caregiver)->postJson('/api/care-team', ['email' => $email])->assertStatus(202);
        $this->postJson('/api/care-team', ['email' => $email])->assertUnprocessable();
        $this->assertDatabaseCount('care_requests', 1);
        $this->assertDatabaseHas('care_requests', ['id' => $requestId, 'patient_id' => $patient->id]);
        Notification::assertSentToTimes($patient, CareRequestReceived::class, 1);
    }

    public function test_unchanged_medication_and_schedule_preserve_doses_and_do_not_repeat_alerts(): void
    {
        Notification::fake();
        $this->travelTo(CarbonImmutable::parse('2026-12-02 08:00', 'Asia/Manila'));
        $patient = User::factory()->create(['role' => 'patient']);
        $caregiver = User::factory()->create(['role' => 'caregiver']);
        $patient->caregivers()->attach($caregiver);
        $base = '/api/patients/'.$patient->id;
        $medication = ['name' => 'Example', 'dosage' => '1 unit', 'frequency' => 'Daily'];
        $schedule = ['scheduled_time' => '09:00', 'days_of_week' => [], 'start_date' => '2026-12-02', 'end_date' => null];
        $medicationId = $this->actingAs($caregiver)->postJson($base.'/medications', $medication)->assertCreated()->json('id');
        $medicationUrl = $base.'/medications/'.$medicationId;
        $scheduleId = $this->postJson($medicationUrl.'/schedules', $schedule)->assertCreated()->json('id');
        $doseIds = DoseLog::orderBy('id')->pluck('id')->all();
        $alertCount = JournalAlert::count();

        $this->patchJson($medicationUrl, $medication)->assertNoContent();
        $this->patchJson($medicationUrl.'/schedules/'.$scheduleId, $schedule)->assertNoContent();
        $this->assertSame($doseIds, DoseLog::orderBy('id')->pluck('id')->all());
        $this->assertSame($alertCount, JournalAlert::count());
        $this->getJson($base.'/journal')->assertJsonPath('week', [])->assertJsonCount(1, 'today');
        $this->getJson($base.'/journal?through=today')->assertJsonCount(7, 'week')
            ->assertJsonPath('week.0.date', '2026-11-26')->assertJsonPath('week.0.doses', [])
            ->assertJsonCount(1, 'week.6.doses');
    }

    public function test_reading_an_alert_twice_keeps_the_original_read_time(): void
    {
        Notification::fake();
        $patient = User::factory()->create(['role' => 'patient']);
        JournalAlert::deliver($patient, $patient->id, 'example', 'plan', 'Example', 'Example update');
        $alert = JournalAlert::sole();
        $url = '/api/notifications/'.$alert->id.'/read';
        $this->actingAs($patient)->patchJson($url)->assertNoContent();
        $readAt = $alert->fresh()->read_at;
        $this->travel(5)->minutes();
        $this->patchJson($url)->assertNoContent();
        $this->assertSame($readAt, $alert->fresh()->read_at);
        $this->getJson('/api/notifications')->assertJsonPath('unread', 0);
    }
}
