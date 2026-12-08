<?php

namespace Tests\Feature;

use App\Models\CareRequest;
use App\Models\User;
use App\Notifications\CareRequestReceived;
use App\Notifications\VerifyCaregiverEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CareConnectionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_sends_a_signed_expiring_verification_link_and_search_only_lists_verified_accounts(): void
    {
        Notification::fake();
        $this->postJson('/api/register', ['name' => 'Maria', 'email' => 'maria@example.test', 'role' => 'caregiver',
            'password' => 'test-password', 'password_confirmation' => 'test-password'])->assertCreated();
        $caregiver = User::where('email', 'maria@example.test')->firstOrFail();
        $this->postJson('/api/care-team', ['email' => 'someone@example.test'])->assertForbidden();
        $this->postJson('/api/caregiver/verification')->assertNoContent();
        Notification::assertSentToTimes($caregiver, VerifyCaregiverEmail::class, 2);
        $link = (new VerifyCaregiverEmail)->toMail($caregiver)->actionUrl;
        $path = parse_url($link, PHP_URL_PATH).'?'.parse_url($link, PHP_URL_QUERY);
        $patient = User::factory()->create(['role' => 'patient']);
        $this->actingAs($patient)->getJson('/api/care-team/search?q=mar')->assertExactJson([]);
        $this->get($path.'x')->assertForbidden();
        $this->get($path)->assertRedirect();
        $this->assertTrue($caregiver->fresh()->hasVerifiedEmail());
        $this->getJson('/api/care-team/search?q=MAR')->assertJsonCount(1)->assertJsonPath('0.name', 'Maria')->assertDontSee($caregiver->email);
        $this->getJson('/api/care-team/search?q=%25%25%25')->assertExactJson([]);
        $this->getJson('/api/care-team/search?q=ma')->assertUnprocessable();
        $this->travel(61)->minutes();
        $this->get($path)->assertForbidden();
    }

    public function test_requester_and_strangers_cannot_grant_access_and_either_member_can_disconnect(): void
    {
        Notification::fake();
        $patient = User::factory()->create(['role' => 'patient']);
        $carer = User::factory()->create(['role' => 'caregiver']);
        $other = User::factory()->create(['role' => 'patient']);
        $journal = '/api/patients/'.$patient->id.'/journal';
        $this->actingAs($carer)->postJson('/api/care-team', ['email' => $patient->email])->assertStatus(202);
        $this->postJson('/api/care-team', ['email' => $patient->email])->assertStatus(202);
        Notification::assertSentToTimes($patient, CareRequestReceived::class, 1);
        $this->getJson('/api/care-team/requests')->assertJsonPath('requests.0.name', $patient->email)->assertDontSee($patient->name);
        $url = '/api/care-team/requests/'.CareRequest::sole()->id;
        $this->patchJson($url)->assertForbidden();
        $this->getJson($journal)->assertForbidden();
        $this->actingAs($other)->patchJson($url)->assertForbidden();
        $this->deleteJson($url)->assertNotFound();
        $this->actingAs($patient)->getJson('/api/care-team/requests')->assertJsonPath('requests.0.incoming', true)->assertJsonPath('requests.0.name', $carer->name);
        $this->patchJson($url)->assertNoContent();
        $this->actingAs($carer)->getJson($journal)->assertOk();
        $this->deleteJson('/api/care-team/'.$patient->id)->assertNoContent();
        $this->getJson($journal)->assertForbidden();
    }

    public function test_mistyped_address_can_be_canceled_and_patient_invitations_can_be_declined(): void
    {
        Notification::fake();
        $patient = User::factory()->create(['role' => 'patient']);
        $carer = User::factory()->create(['role' => 'caregiver']);
        $this->actingAs($carer)->postJson('/api/care-team', ['email' => 'typo@example.test'])
            ->assertStatus(202)->assertJsonPath('unmatched', true);
        $this->getJson('/api/care-team/requests')->assertJsonPath('requests.0.name', 'typo@example.test')
            ->assertJsonPath('requests.0.unmatched', true);
        $this->deleteJson('/api/care-team/requests/'.CareRequest::sole()->id)->assertNoContent();
        Notification::assertNothingSent();
        $this->actingAs($patient)->postJson('/api/care-team', ['caregiver_id' => $carer->id])->assertStatus(202);
        $url = '/api/care-team/requests/'.CareRequest::sole()->id;
        $this->patchJson($url)->assertForbidden();
        $this->actingAs($carer)->deleteJson($url)->assertNoContent();
        $this->patchJson($url)->assertNotFound();
        $this->assertDatabaseCount('caregiver_patient', 0);
    }
}
