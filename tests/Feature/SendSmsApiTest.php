<?php

namespace Tests\Feature;

use App\Jobs\SendSmsJob;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SendSmsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_queues_sms_messages_using_api_key_header(): void
    {
        Queue::fake();

        $apiKey = 'sms_test_header_key';
        $project = Project::factory()->create([
            'api_key_hash' => hash('sha256', $apiKey),
            'provider' => 'fake',
        ]);

        $response = $this->withHeaders([
            'X-API-Key' => $apiKey,
        ])->postJson('/api/sms/send', [
            'phones' => ['+998901112233', '+998991234567'],
            'message' => 'Ваш код: 1234',
        ]);

        $response->assertStatus(202)
            ->assertJsonPath('data.project_id', $project->id)
            ->assertJsonPath('data.provider', 'fake')
            ->assertJsonPath('data.queued_count', 2);

        $this->assertDatabaseCount('sms_messages', 2);

        Queue::assertPushed(SendSmsJob::class, 2);
    }

    public function test_it_accepts_api_key_in_body_as_fallback(): void
    {
        Queue::fake();

        $apiKey = 'sms_test_body_key';
        Project::factory()->create([
            'api_key_hash' => hash('sha256', $apiKey),
        ]);

        $response = $this->postJson('/api/sms/send', [
            'api_key' => $apiKey,
            'phones' => ['+998901234567'],
            'message' => 'Тест',
        ]);

        $response->assertStatus(202)
            ->assertJsonPath('data.queued_count', 1);

        Queue::assertPushed(SendSmsJob::class, 1);
    }

    public function test_it_validates_phones_and_bulk_size_limit(): void
    {
        $apiKey = 'sms_invalid_phones_key';
        Project::factory()->create([
            'api_key_hash' => hash('sha256', $apiKey),
        ]);

        $phones = [];
        for ($i = 0; $i < 101; $i++) {
            $phones[] = '+998901234567';
        }

        $response = $this->withHeaders([
            'X-API-Key' => $apiKey,
        ])->postJson('/api/sms/send', [
            'phones' => $phones,
            'message' => 'Тест',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['phones']);
    }

    public function test_it_rejects_invalid_api_key(): void
    {
        $response = $this->withHeaders([
            'X-API-Key' => 'wrong-key',
        ])->postJson('/api/sms/send', [
            'phones' => ['+998901234567'],
            'message' => 'Тест',
        ]);

        $response->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid API key.');
    }
}
