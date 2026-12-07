<?php

namespace Tests\Feature;

use App\Models\DoseLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ValidationTest extends TestCase
{
    use RefreshDatabase;

    public static function invalidRegistration(): array
    {
        return [
            'blank name' => [['name' => '   '], 'name'],
            'name array' => [['name' => ['Alex']], 'name'],
            'long name' => [['name' => str_repeat('a', 256)], 'name'],
            'email array' => [['email' => ['alex@example.test']], 'email'],
            'invalid email' => [['email' => 'not-an-email'], 'email'],
            'unknown role' => [['role' => 'admin'], 'role'],
            'role array' => [['role' => ['patient']], 'role'],
            'password array' => [['password' => ['password']], 'password'],
            'short password' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
            'mismatched password' => [['password_confirmation' => 'different'], 'password'],
            'long password' => [['password' => str_repeat('a', 73), 'password_confirmation' => str_repeat('a', 73)], 'password'],
            'multibyte password' => [['password' => str_repeat('é', 37), 'password_confirmation' => str_repeat('é', 37)], 'password'],
            'null character' => [['password' => "valid\0password", 'password_confirmation' => "valid\0password"], 'password'],
        ];
    }

    #[DataProvider('invalidRegistration')]
    public function test_invalid_registration_returns_field_errors_without_creating_an_account(array $changes, string $field): void
    {
        Notification::fake();
        $this->postJson('/api/register', array_replace([
            'name' => 'Alex', 'email' => 'alex@example.test', 'role' => 'patient',
            'password' => 'valid-password', 'password_confirmation' => 'valid-password',
        ], $changes))->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertDatabaseCount('users', 0);
        Notification::assertNothingSent();
    }

    public function test_email_normalization_and_profile_allowlist_keep_valid_flows_working(): void
    {
        $this->postJson('/api/register', [
            'name' => ' Alex ', 'email' => ' ALEX@EXAMPLE.TEST ',
            'password' => 'valid-password', 'password_confirmation' => 'valid-password',
        ])->assertCreated();
        $user = User::sole();
        $this->assertSame('alex@example.test', $user->email);
        $this->postJson('/api/logout')->assertNoContent();
        $this->postJson('/api/login', ['email' => ' ALEX@EXAMPLE.TEST ', 'password' => 'valid-password'])->assertNoContent();
        $this->patchJson('/api/profile', [
            'name' => ' Alex Updated ', 'email' => ' UPDATED@EXAMPLE.TEST ',
            'role' => 'caregiver', 'email_verified_at' => now(), 'password' => 'injected-password',
        ])->assertOk()->assertJsonPath('email', 'updated@example.test')->assertJsonPath('role', 'patient');
        $this->assertTrue(Hash::check('valid-password', $user->fresh()->password));
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_duplicate_email_and_invalid_profile_cannot_change_the_account(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user)->patchJson('/api/profile', ['name' => 'Alex', 'email' => strtoupper($other->email)])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->patchJson('/api/profile', ['name' => ' ', 'email' => [$other->email]])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'email']);
        $this->assertSame($user->email, $user->fresh()->email);
    }

    public function test_malformed_current_passwords_return_errors_and_do_not_reach_authentication(): void
    {
        $user = User::factory()->create();
        $this->postJson('/api/login', ['email' => $user->email, 'password' => ['password']])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password', 'remember' => ['yes']])
            ->assertUnprocessable()->assertJsonValidationErrors('remember');
        $this->actingAs($user)->putJson('/api/password', [
            'current_password' => ['password'], 'password' => 'valid-password', 'password_confirmation' => 'valid-password',
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->postJson('/confirm-password', ['password' => ['password']])->assertUnprocessable();
        $this->deleteJson('/profile', ['password' => ['password']])->assertUnprocessable();
        $this->assertDatabaseCount('users', 1);
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_existing_long_passwords_still_work_but_new_passwords_respect_bcrypt_bytes(): void
    {
        $old = str_repeat('x', 80);
        $user = User::factory()->create(['password' => Hash::make($old)]);
        $this->postJson('/api/login', ['email' => $user->email, 'password' => $old])->assertNoContent();
        $this->putJson('/api/password', [
            'current_password' => $old, 'password' => str_repeat('é', 37), 'password_confirmation' => str_repeat('é', 37),
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
        $new = str_repeat('é', 36);
        $this->putJson('/api/password', [
            'current_password' => $old, 'password' => $new, 'password_confirmation' => $new,
        ])->assertNoContent();
        $this->assertTrue(Hash::check($new, $user->fresh()->password));
    }

    public static function invalidSchedule(): array
    {
        return [
            'time array' => [['scheduled_time' => ['08:00']], 'scheduled_time'],
            'invalid time' => [['scheduled_time' => '24:00'], 'scheduled_time'],
            'non-list weekdays' => [['days_of_week' => ['named' => 'mon']], 'days_of_week'],
            'duplicate weekdays' => [['days_of_week' => ['mon', 'mon']], 'days_of_week.0'],
            'invalid weekday' => [['days_of_week' => ['someday']], 'days_of_week.0'],
            'nested weekdays' => [['days_of_week' => [['mon']]], 'days_of_week.0'],
            'invalid date' => [['start_date' => '2026-02-30'], 'start_date'],
            'backdated creation' => [['start_date' => '0001-01-01'], 'start_date'],
            'date array' => [['start_date' => ['2026-12-08']], 'start_date'],
            'end before start' => [['end_date' => '2026-12-07'], 'end_date'],
        ];
    }

    private function medicationUrl(): string
    {
        Notification::fake();
        $this->travelTo(CarbonImmutable::parse('2026-12-08 08:00', 'Asia/Manila'));
        $patient = User::factory()->create(['role' => 'patient']);
        $caregiver = User::factory()->create(['role' => 'caregiver']);
        $patient->caregivers()->attach($caregiver);
        $base = '/api/patients/'.$patient->id.'/medications';
        $id = $this->actingAs($caregiver)->postJson($base, [
            'name' => 'Example', 'dosage' => '1 unit', 'frequency' => 'Daily',
        ])->assertCreated()->json('id');

        return $base.'/'.$id;
    }

    #[DataProvider('invalidSchedule')]
    public function test_invalid_schedule_fields_cannot_generate_doses(array $changes, string $field): void
    {
        $url = $this->medicationUrl();
        $this->postJson($url.'/schedules', array_replace([
            'scheduled_time' => '09:00', 'days_of_week' => [], 'start_date' => '2026-12-08', 'end_date' => null,
        ], $changes))->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertDatabaseCount('medication_schedules', 0);
        $this->assertDatabaseCount('dose_logs', 0);
    }

    public function test_schedule_edit_preserves_history_even_when_the_start_is_moved_back(): void
    {
        $url = $this->medicationUrl().'/schedules';
        $fields = ['scheduled_time' => '09:00', 'days_of_week' => [], 'start_date' => '2026-12-08', 'end_date' => null];
        $id = $this->postJson($url, $fields)->assertCreated()->json('id');
        $this->travel(2)->days();
        $this->patchJson($url.'/'.$id, [...$fields, 'scheduled_time' => '10:00'])->assertNoContent();
        $count = DoseLog::count();
        $this->patchJson($url.'/'.$id, [...$fields, 'start_date' => '1900-01-01'])->assertNoContent();
        $this->assertSame($count, DoseLog::count());
        $this->assertDatabaseHas('medication_schedules', ['id' => $id, 'start_date' => '1900-01-01']);
        $this->assertDatabaseHas('dose_logs', ['due_date' => '2026-12-08', 'due_time' => '09:00']);
        $this->assertDatabaseMissing('dose_logs', ['due_date' => '1900-01-01']);
    }

    public function test_medication_fields_are_bounded_and_cannot_overwrite_server_owned_fields(): void
    {
        $url = $this->medicationUrl();
        $this->patchJson($url, ['name' => ' ', 'dosage' => str_repeat('x', 101), 'frequency' => [], 'notes' => str_repeat('x', 2001)])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'dosage', 'frequency', 'notes']);
        $patientId = (int) explode('/', $url)[3];
        $this->patchJson($url, [
            'name' => 'Updated', 'dosage' => '1 unit', 'frequency' => 'Daily',
            'is_active' => false, 'patient_id' => 99999,
        ])->assertNoContent();
        $this->assertDatabaseHas('medications', ['patient_id' => $patientId, 'name' => 'Updated', 'is_active' => true]);
    }

    public function test_small_features_reject_invalid_input_without_changing_preferences_or_links(): void
    {
        Notification::fake();
        $patient = User::factory()->create(['role' => 'patient']);
        $this->actingAs($patient)->postJson('/api/care-team', ['caregiver_id' => 0])->assertUnprocessable();
        $this->postJson('/api/care-team', ['email' => ['wrong@example.test']])->assertUnprocessable();
        $this->getJson('/api/care-team/search?q[]=bad')->assertUnprocessable();
        $this->getJson('/api/calendar?month[]=2026-12')->assertUnprocessable();
        $this->getJson('/api/notifications?page=-1')->assertUnprocessable();
        $this->getJson('/api/patients/'.$patient->id.'/journal?page[]=1')->assertUnprocessable();
        $this->getJson('/api/patients/'.$patient->id.'/journal?through[]=today')->assertUnprocessable();
        $this->putJson('/api/notifications/preferences', ['email_enabled' => ['false'], 'reminder_window' => 7])
            ->assertUnprocessable()->assertJsonValidationErrors(['email_enabled', 'reminder_window']);
        $this->assertDatabaseCount('care_requests', 0);
        $this->assertTrue($patient->fresh()->email_alerts);
        $this->assertSame(15, $patient->fresh()->reminder_window);
    }

    public function test_oversized_numeric_route_ids_return_not_found_instead_of_server_errors(): void
    {
        $this->actingAs(User::factory()->create());
        $id = str_repeat('9', 30);
        $this->patchJson('/api/notifications/'.$id.'/read')->assertNotFound();
        $this->patchJson('/api/care-team/requests/'.$id)->assertNotFound();
        $this->deleteJson('/api/care-team/requests/'.$id)->assertNotFound();
        $this->deleteJson('/api/care-team/'.$id)->assertNotFound();
    }

    public function test_api_writes_still_require_csrf_when_not_using_the_test_bypass(): void
    {
        $this->app['env'] = 'local';
        $this->postJson('/api/register', [
            'name' => 'Alex', 'email' => 'alex@example.test',
            'password' => 'valid-password', 'password_confirmation' => 'valid-password',
        ])->assertStatus(419);
        $this->assertDatabaseCount('users', 0);
    }
}
