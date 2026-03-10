<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_project_and_returns_plain_api_key_once(): void
    {
        $response = $this->postJson('/api/projects', [
            'name' => 'E-commerce',
            'description' => 'Main online store',
            'provider' => 'fake',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'E-commerce')
            ->assertJsonPath('data.provider', 'fake')
            ->assertJsonStructure([
                'data' => ['id', 'name', 'description', 'provider', 'is_active'],
                'meta' => ['api_key'],
            ]);

        $plainApiKey = (string) $response->json('meta.api_key');
        $this->assertNotSame('', $plainApiKey);

        $project = Project::query()->firstOrFail();
        $this->assertSame(hash('sha256', $plainApiKey), $project->api_key_hash);
    }

    public function test_it_updates_project_settings(): void
    {
        $project = Project::factory()->create([
            'name' => 'Old name',
            'provider' => 'fake',
            'is_active' => true,
        ]);

        $response = $this->patchJson("/api/projects/{$project->id}", [
            'name' => 'New name',
            'is_active' => false,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'New name')
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'New name',
            'is_active' => 0,
        ]);
    }

    public function test_it_rejects_unknown_provider_on_create(): void
    {
        $response = $this->postJson('/api/projects', [
            'name' => 'Bad project',
            'provider' => 'unknown-provider',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['provider']);
    }
}
