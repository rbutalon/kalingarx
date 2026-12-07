<?php

namespace Tests\Feature;

use App\Models\DoseLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ResourceUpdatesTest extends TestCase
{
    use RefreshDatabase;

    public static function updateMethods(): array
    {
        return [['PATCH'], ['PUT']];
    }

    #[DataProvider('updateMethods')]
    public function test_medication_and_schedule_updates_preserve_permissions_and_parent_scoping(string $method): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-02 00:30', 'Asia/Manila'));
        $patient = User::factory()->create(['role' => 'patient']);
        $caregiver = User::factory()->create(['role' => 'caregiver']);
        $patient->caregivers()->attach($caregiver);
        $base = '/api/patients/'.$patient->id.'/medications';
        $medicationData = ['name' => 'Example A', 'dosage' => '1 unit', 'frequency' => 'Daily'];
        $scheduleData = ['scheduled_time' => '08:00', 'days_of_week' => [], 'start_date' => '2026-12-02', 'end_date' => null];

        $this->json($method, $base.'/1', $medicationData)->assertUnauthorized();
        $this->json($method, $base.'/1/schedules/1', $scheduleData)->assertUnauthorized();
        $medication = $this->actingAs($caregiver)->postJson($base, $medicationData)->assertCreated()->json('id');
        $medicationUrl = $base.'/'.$medication;
        $schedule = $this->postJson($medicationUrl.'/schedules', $scheduleData)->assertCreated()->json('id');
        $scheduleUrl = $medicationUrl.'/schedules/'.$schedule;

        $this->actingAs($patient)->getJson($medicationUrl)->assertOk();
        $this->json($method, $medicationUrl, $medicationData)->assertForbidden();
        $this->json($method, $scheduleUrl, $scheduleData)->assertForbidden();

        $unlinkedCaregiver = User::factory()->create(['role' => 'caregiver']);
        $this->actingAs($unlinkedCaregiver)->json($method, $medicationUrl, $medicationData)->assertForbidden();
        $this->json($method, $scheduleUrl, $scheduleData)->assertForbidden();

        $otherPatient = User::factory()->create(['role' => 'patient']);
        $otherPatient->caregivers()->attach($caregiver);
        $wrongPatientUrl = '/api/patients/'.$otherPatient->id.'/medications/'.$medication;
        $this->actingAs($caregiver)->json($method, $wrongPatientUrl, $medicationData)->assertNotFound();
        $this->json($method, $wrongPatientUrl.'/schedules/'.$schedule, $scheduleData)->assertNotFound();
        $otherMedication = $this->postJson($base, $medicationData)->assertCreated()->json('id');
        $this->json($method, $base.'/'.$otherMedication.'/schedules/'.$schedule, $scheduleData)->assertNotFound();

        $this->json($method, $medicationUrl, [...$medicationData, 'dosage' => '2 units'])->assertNoContent();
        $this->assertDatabaseHas('medications', ['id' => $medication, 'dosage' => '2 units']);
        $this->json($method, $scheduleUrl, [...$scheduleData, 'scheduled_time' => '09:00'])->assertNoContent();
        $this->assertDatabaseHas('medication_schedules', ['id' => $schedule, 'scheduled_time' => '09:00']);
    }

    #[DataProvider('updateMethods')]
    public function test_only_the_owning_patient_can_update_a_dose(string $method): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-02 00:30', 'Asia/Manila'));
        $patient = User::factory()->create(['role' => 'patient']);
        $caregiver = User::factory()->create(['role' => 'caregiver']);
        $patient->caregivers()->attach($caregiver);
        $base = '/api/patients/'.$patient->id.'/medications';
        $medication = $this->actingAs($caregiver)->postJson($base, [
            'name' => 'Example A', 'dosage' => '1 unit', 'frequency' => 'Daily',
        ])->assertCreated()->json('id');
        $this->postJson($base.'/'.$medication.'/schedules', [
            'scheduled_time' => '08:00', 'days_of_week' => [], 'start_date' => '2026-12-02', 'end_date' => '2026-12-02',
        ])->assertCreated();
        $dose = DoseLog::sole();
        $url = '/api/doses/'.$dose->id;

        $this->json($method, $url, ['status' => 'taken'])->assertForbidden();
        $otherPatient = User::factory()->create(['role' => 'patient']);
        $this->actingAs($otherPatient)->json($method, $url, ['status' => 'taken'])->assertForbidden();
        $this->actingAs($patient)->json($method, $url, ['status' => 'taken'])->assertNoContent();
        $this->assertDatabaseHas('dose_logs', ['id' => $dose->id, 'status' => 'taken']);
    }
}
