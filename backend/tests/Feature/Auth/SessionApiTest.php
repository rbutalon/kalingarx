<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_react_client_can_register_reload_its_session_and_sign_out(): void
    {
        $this->getJson('/api/session')
            ->assertOk()
            ->assertCookie('XSRF-TOKEN')
            ->assertExactJson(['user' => null]);

        $this->postJson('/api/register', [
            'name' => 'Alex',
            'email' => 'alex@example.test',
            'password' => 'example-password',
            'password_confirmation' => 'example-password',
        ])->assertCreated();

        $user = User::firstOrFail();
        $this->getJson('/api/session')->assertExactJson([
            'user' => ['id' => $user->id, 'name' => 'Alex', 'email' => 'alex@example.test', 'role' => 'patient'],
        ]);

        $this->postJson('/api/logout')->assertNoContent();
        $this->assertGuest();
        $this->getJson('/api/session')->assertExactJson(['user' => null]);
    }

    public function test_login_returns_json_errors_and_uses_the_existing_session_guard(): void
    {
        $user = User::factory()->create();
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'incorrect'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertGuest();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertNoContent();
        $this->assertAuthenticatedAs($user);
        $this->postJson('/api/login')->assertConflict();
    }

    public function test_registration_errors_are_returned_to_the_form(): void
    {
        $this->postJson('/api/register', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
        $this->assertGuest();
    }

    public function test_profile_updates_return_the_signed_in_users_new_details(): void
    {
        $user = User::factory()->create(['role' => 'patient']);
        $fields = ['name' => 'Alex Rivera Santos', 'email' => 'alex@example.test'];

        $this->patchJson('/api/profile', $fields)->assertUnauthorized();
        $this->actingAs($user)->patchJson('/api/profile', $fields)->assertOk()
            ->assertExactJson([...$fields, 'id' => $user->id, 'role' => 'patient']);
        $this->getJson('/api/session')->assertJsonPath('user.name', $fields['name']);
    }

    public function test_password_settings_require_the_current_password(): void
    {
        $fields = ['password' => 'a-new-password', 'password_confirmation' => 'a-new-password'];
        $this->putJson('/api/password', $fields)->assertUnauthorized();
        $user = User::factory()->create();
        $this->actingAs($user)->putJson('/api/password', $fields + ['current_password' => 'incorrect'])
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->putJson('/api/password', $fields + ['current_password' => 'password'])->assertNoContent();
        $this->postJson('/api/logout')->assertNoContent();
        $this->postJson('/api/login', ['email' => $user->email, 'password' => $fields['password']])->assertNoContent();
    }
}
