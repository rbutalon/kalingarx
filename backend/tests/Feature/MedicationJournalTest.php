<?php

namespace Tests\Feature;

use App\Models\DoseLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicationJournalTest extends TestCase
{
    use RefreshDatabase;

    private User $patient;

    private User $carer;

    private string $base;

    private array $med = ['name' => 'Example A', 'dosage' => '1 unit', 'frequency' => 'Daily', 'notes' => 'Journal test'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-02 00:30', 'Asia/Manila'));
        $this->patient = User::factory()->create(['role' => 'patient']);
        $this->carer = User::factory()->create(['role' => 'caregiver']);
        $this->base = '/api/patients/'.$this->patient->id;
    }

    public function test_only_the_patient_can_grant_access_and_only_linked_caregivers_can_manage_records(): void
    {
        $this->getJson($this->base.'/journal')->assertUnauthorized();
        $this->actingAs($this->carer)->getJson($this->base.'/journal')->assertForbidden();
        $this->postJson('/api/care-team', ['email' => $this->patient->email])->assertStatus(202);
        $this->getJson($this->base.'/journal')->assertForbidden();
        $this->actingAs($this->patient)->patchJson('/api/care-team/requests/'.\App\Models\CareRequest::firstOrFail()->id)->assertNoContent();
        $this->postJson($this->base.'/medications', $this->med)->assertForbidden();
        $this->actingAs($this->carer)->getJson('/api/care-team')->assertJsonPath('0.id', $this->patient->id);
        $this->getJson($this->base.'/journal')->assertOk();
        $medId = $this->postJson($this->base.'/medications', $this->med)->assertCreated()->json('id');
        $other = User::factory()->create(['role' => 'patient']);
        $other->caregivers()->attach($this->carer);
        $this->deleteJson('/api/patients/'.$other->id.'/medications/'.$medId)->assertNotFound();
        $this->actingAs($this->patient)->deleteJson('/api/care-team/'.$this->carer->id)->assertNoContent();
        $this->actingAs($this->carer)->patchJson($this->base.'/medications/'.$medId, $this->med)->assertForbidden();
        $this->getJson($this->base.'/journal')->assertForbidden();
    }

    public function test_weekly_review_includes_empty_days_and_only_the_selected_patients_records(): void
    {
        $this->patient->caregivers()->attach($this->carer);
        $id = $this->actingAs($this->carer)->postJson($this->base.'/medications', $this->med)->json('id');
        $this->postJson($this->base.'/medications/'.$id.'/schedules', [
            'scheduled_time' => '08:15', 'days_of_week' => [], 'start_date' => '2026-12-02', 'end_date' => null,
        ])->assertCreated();
        $this->travel(2)->days();
        $url = $this->base.'/journal?through=';
        $this->getJson($url.'today')->assertOk()->assertJsonCount(7, 'week')
            ->assertJsonCount(0, 'week.3.doses')->assertJsonPath('week.4.date', '2026-12-02')
            ->assertJsonPath('week.6.doses.0.status', 'pending');
        $this->actingAs($this->patient)->patchJson('/api/doses/'.DoseLog::firstOrFail()->id, ['status' => 'missed'])->assertNoContent();
        $this->getJson($url.'2026-12-02')->assertJsonPath('week.6.doses.0.status', 'missed');
        $this->getJson($url.'2026-12-05')->assertUnprocessable();
        $this->actingAs(User::factory()->create())->getJson($url.'today')->assertForbidden();
    }

    public function test_monthly_calendar_shows_own_dose_records_and_projects_future_recurrences(): void
    {
        $this->patient->caregivers()->attach($this->carer);
        $id = $this->actingAs($this->carer)->postJson($this->base.'/medications', $this->med)->json('id');
        $this->postJson($this->base.'/medications/'.$id.'/schedules', [
            'scheduled_time' => '08:15', 'days_of_week' => ['wed'], 'start_date' => '2026-12-02', 'end_date' => '2027-01-15',
        ])->assertCreated();
        $this->getJson('/api/calendar?month=2027-01')->assertForbidden();
        $this->actingAs($this->patient)->patchJson('/api/doses/'.DoseLog::firstOrFail()->id, ['status' => 'taken'])->assertNoContent();
        $this->getJson('/api/calendar?month=2026-12')->assertOk()->assertJsonCount(5)->assertJsonPath('0.status', 'taken');
        $this->getJson('/api/calendar?month=2027-01')->assertOk()->assertJsonCount(2)
            ->assertJsonPath('0.due_date', '2027-01-06')->assertJsonPath('1.due_date', '2027-01-13');
        $this->getJson('/api/calendar?month=2027-13')->assertUnprocessable();
        $this->actingAs(User::factory()->create(['role' => 'patient']))->getJson('/api/calendar?month=2026-12')->assertExactJson([]);
    }

    public function test_recurring_schedule_edits_and_removal_keep_dose_history(): void
    {
        $this->patient->caregivers()->attach($this->carer);
        $medId = $this->actingAs($this->carer)->postJson($this->base.'/medications', $this->med)->assertCreated()->json('id');
        $url = $this->base.'/medications/'.$medId;
        $schedule = ['scheduled_time' => '08:15', 'days_of_week' => ['wed', 'fri'], 'start_date' => '2026-12-02', 'end_date' => '2026-12-05'];
        $scheduleId = $this->postJson($url.'/schedules', $schedule)->assertCreated()->json('id');
        $journal = $this->getJson($this->base.'/journal')->assertOk()->assertJsonCount(1, 'today')->assertJsonCount(1, 'upcoming')
            ->assertJsonPath('upcoming.0.due_date', '2026-12-04')->assertJsonPath('today.0.status', 'pending')->json();
        $dose = '/api/doses/'.$journal['today'][0]['id'];
        $this->patchJson($dose, ['status' => 'taken'])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'patient']))->patchJson($dose, ['status' => 'taken'])->assertForbidden();
        $this->actingAs($this->patient)->patchJson('/api/doses/'.$journal['upcoming'][0]['id'], ['status' => 'taken'])->assertUnprocessable();
        $this->patchJson($dose, ['status' => 'taken'])->assertNoContent();
        $this->patchJson($dose, ['status' => 'taken'])->assertNoContent();
        $this->patchJson($dose, ['status' => 'missed'])->assertConflict();
        $this->actingAs($this->carer)->patchJson($url, [...$this->med, 'dosage' => '2 units'])->assertNoContent();
        $this->patchJson($url.'/schedules/'.$scheduleId, [...$schedule, 'scheduled_time' => '09:30'])->assertNoContent();
        $this->getJson($this->base.'/journal')->assertJsonCount(1, 'today')->assertJsonCount(1, 'upcoming')
            ->assertJsonPath('history.data.0.dosage', '1 unit')->assertJsonPath('history.data.0.due_time', '08:15')
            ->assertJsonPath('upcoming.0.dosage', '2 units')->assertJsonPath('upcoming.0.due_time', '09:30');
        $this->deleteJson($url)->assertNoContent();
        $this->getJson($this->base.'/journal')->assertJsonCount(0, 'medications')->assertJsonCount(0, 'upcoming')
            ->assertJsonPath('history.data.0.status', 'taken');
    }

    public function test_open_ended_schedules_fill_elapsed_days_once_and_allow_late_recording(): void
    {
        $this->patient->caregivers()->attach($this->carer);
        $id = $this->actingAs($this->carer)->postJson($this->base.'/medications', $this->med)->json('id');
        $url = $this->base.'/medications/'.$id.'/schedules';
        $schedule = ['scheduled_time' => '11:00', 'days_of_week' => [], 'start_date' => '2026-12-02', 'end_date' => null];
        $this->postJson($url, [...$schedule, 'end_date' => '2026-12-01'])->assertUnprocessable();
        $this->postJson($url, $schedule)->assertCreated();
        $this->travel(15)->days();
        $this->actingAs($this->patient)->getJson($this->base.'/journal')->assertJsonCount(15, 'history.data')->assertJsonCount(1, 'today');
        $this->getJson($this->base.'/journal')->assertJsonCount(15, 'history.data');
        $dose = DoseLog::orderBy('due_date')->firstOrFail();
        $this->patchJson('/api/doses/'.$dose->id, ['status' => 'missed'])->assertNoContent();
        $this->assertDatabaseHas('dose_logs',['id' => $dose->id, 'status' => 'missed']);
        $this->assertNotNull($dose->fresh()->logged_at);
    }
}
