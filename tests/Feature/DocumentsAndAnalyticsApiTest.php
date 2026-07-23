<?php

namespace Tests\Feature;

use App\Models\AnalyticsEvent;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DocumentsAndAnalyticsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_document_filters_use_the_document_date(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        Document::create([
            'title' => 'Informe diciembre',
            'description' => 'Documento institucional',
            'category' => 'Informe',
            'document_date' => '2025-12-03',
            'visibility' => 'public',
            'path' => 'documents/test.pdf',
            'original_name' => 'test.pdf',
            'mime_type' => 'application/pdf',
            'size' => 100,
            'uploaded_by' => $user->id,
        ]);

        $this->getJson('/api/documents?year=2025&month=12')
            ->assertOk()
            ->assertJsonCount(1, 'documents.data')
            ->assertJsonPath('documents.data.0.title', 'Informe diciembre');

        $this->getJson('/api/documents?year=2026')
            ->assertOk()
            ->assertJsonCount(0, 'documents.data');
    }

    public function test_only_admins_can_view_the_analytics_summary(): void
    {
        AnalyticsEvent::create([
            'session_id' => 'session-1',
            'event_type' => 'visit',
            'path' => '/',
            'created_at' => now(),
        ]);

        $this->getJson('/api/admin/analytics/summary')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(['role' => 'admin', 'is_active' => true]));

        $this->getJson('/api/admin/analytics/summary')
            ->assertOk()
            ->assertJsonPath('visits', 1);
    }
}
