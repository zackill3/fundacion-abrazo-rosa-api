<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

    public function test_an_administrator_can_create_multiple_administrator_accounts(): void
    {
        $administrator = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($administrator, 'sanctum')
            ->postJson('/api/admin/users', [
                'name' => 'Segunda administradora',
                'email' => 'segunda@example.com',
                'password' => 'Secret123!',
                'password_confirmation' => 'Secret123!',
            ])
            ->assertCreated()
            ->assertJsonPath('user.email', 'segunda@example.com')
            ->assertJsonPath('user.role', 'admin');

        $this->assertDatabaseCount('users', 2);
        $this->assertTrue(Hash::check(
            'Secret123!',
            User::where('email', 'segunda@example.com')->firstOrFail()->password
        ));
    }

    public function test_an_administrator_can_change_another_administrators_password(): void
    {
        $administrator = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
        $managedAdministrator = User::factory()->create([
            'email' => 'managed@example.com',
            'password' => 'OldSecret123!',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $managedAdministrator->createToken('existing-session');

        $this->actingAs($administrator, 'sanctum')
            ->patchJson('/api/admin/users/'.$managedAdministrator->id, [
                'password' => 'NewSecret123!',
                'password_confirmation' => 'NewSecret123!',
            ])
            ->assertOk();

        $managedAdministrator->refresh();
        $this->assertTrue(Hash::check('NewSecret123!', $managedAdministrator->password));
        $this->assertCount(0, $managedAdministrator->tokens);
    }

    public function test_an_administrator_cannot_deactivate_their_own_account(): void
    {
        $administrator = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($administrator, 'sanctum')
            ->patchJson('/api/admin/users/'.$administrator->id, [
                'is_active' => false,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'No puedes desactivar tu propia cuenta.');
    }
}
