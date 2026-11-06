<?php

namespace Tests\Feature;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CargoTraceFixtures;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use CargoTraceFixtures, RefreshDatabase;

    public function test_login_with_valid_credentials_returns_token(): void
    {
        $user = $this->makeUser(Role::Operator, ['email' => 'op@example.test']);

        $this->postJson('/api/login', ['email' => 'op@example.test', 'password' => 'password'])
            ->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']])
            ->assertJsonPath('user.role', 'operator');
    }

    public function test_login_with_invalid_credentials_is_rejected(): void
    {
        $this->makeUser(Role::Customer, ['email' => 'c@example.test']);

        $this->postJson('/api/login', ['email' => 'c@example.test', 'password' => 'wrong-password'])
            ->assertStatus(401)
            ->assertJsonPath('message', 'Invalid credentials.');
    }

    public function test_api_requires_authentication(): void
    {
        $this->getJson('/api/user')->assertStatus(401);
        $this->getJson('/api/shipments')->assertStatus(401);
    }

    public function test_register_always_creates_a_customer(): void
    {
        $this->postJson('/api/register', [
            'name' => 'New Person',
            'email' => 'new@example.test',
            'password' => 'secret-pass-1',
            'password_confirmation' => 'secret-pass-1',
            'role' => 'admin',
        ])->assertStatus(201)->assertJsonPath('user.role', 'customer');

        $this->assertDatabaseHas('users', ['email' => 'new@example.test', 'role' => 'customer']);
    }

    public function test_register_validates_input(): void
    {
        $this->postJson('/api/register', ['email' => 'not-an-email'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_guest_is_redirected_to_login_on_web(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/shipments')->assertRedirect('/login');
    }

    public function test_web_login_and_logout(): void
    {
        $this->makeUser(Role::Admin, ['email' => 'admin@example.test']);

        $this->post('/login', ['email' => 'admin@example.test', 'password' => 'password'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticated();

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }
}
