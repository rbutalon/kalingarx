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
            'user' => ['id' => $user->id, 'name' => 'Alex', 'email' => 'alex@example.test'],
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
}
