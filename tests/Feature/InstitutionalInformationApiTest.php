<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InstitutionalInformationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_policy_is_publicly_available_after_an_admin_updates_it(): void
    {
        $policy = "Política institucional.\n\nProtegemos los datos personales.";

        $this->patchJson('/api/admin/institutional-information', [
            'data_processing_policy' => $policy,
        ])->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]));

        $this->patchJson('/api/admin/institutional-information', [
            'data_processing_policy' => $policy,
        ])
            ->assertOk()
            ->assertJsonPath(
                'institutional_information.data_processing_policy',
                $policy
            );

        $this->getJson('/api/institutional-information')
            ->assertOk()
            ->assertJsonPath(
                'institutional_information.data_processing_policy',
                $policy
            );
    }

    public function test_the_policy_cannot_be_saved_empty(): void
    {
        Sanctum::actingAs(User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]));

        $this->patchJson('/api/admin/institutional-information', [
            'data_processing_policy' => '',
        ])->assertUnprocessable();
    }
}
