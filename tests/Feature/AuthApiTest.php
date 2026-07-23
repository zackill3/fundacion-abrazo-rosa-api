<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_administrator_can_register_and_receive_a_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Administración',
            'email' => 'admin@example.com',
            'password' => 'Secret123!',
            'signupCode' => 'test-admin-code',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('user.role', 'admin')
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']]);

        $this->assertDatabaseHas('users', ['email' => 'admin@example.com']);
    }

    public function test_registration_rejects_an_invalid_private_code(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Administración',
            'email' => 'admin@example.com',
            'password' => 'Secret123!',
            'signupCode' => 'incorrect',
        ])->assertForbidden();
    }

    public function test_an_active_administrator_can_login_and_open_profile(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'Secret123!',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'Secret123!',
        ])->assertOk();

        $token = $login->json('token');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'admin@example.com');
    }

    public function test_protected_routes_reject_anonymous_requests(): void
    {
        $this->getJson('/api/admin/users')->assertUnauthorized();
    }
}
