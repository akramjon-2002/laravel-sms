<?php

namespace Tests\Feature;

use App\Enums\SmsStatus;
use App\Models\Project;
use App\Models\SmsMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SmsHistoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_only_project_history_with_filters(): void
    {
        $apiKey = 'sms_history_key';
        $project = Project::factory()->create([
            'api_key_hash' => hash('sha256', $apiKey),
        ]);
        $anotherProject = Project::factory()->create();

        SmsMessage::factory()->create([
            'project_id' => $project->id,
            'phone' => '+998901112233',
            'status' => SmsStatus::Sent,
            'created_at' => Carbon::parse('2026-03-01 10:00:00'),
        ]);

        SmsMessage::factory()->create([
            'project_id' => $project->id,
            'phone' => '+998901112234',
            'status' => SmsStatus::Failed,
            'created_at' => Carbon::parse('2026-03-02 10:00:00'),
        ]);

        SmsMessage::factory()->create([
            'project_id' => $anotherProject->id,
            'phone' => '+998901112233',
            'status' => SmsStatus::Sent,
            'created_at' => Carbon::parse('2026-03-01 10:00:00'),
        ]);

        $response = $this->withHeaders([
            'X-API-Key' => $apiKey,
        ])->getJson('/api/sms/history?status=sent&phone=%2B998901112233&date_from=2026-03-01&date_to=2026-03-10');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.phone', '+998901112233')
            ->assertJsonPath('data.0.status', 'sent');
    }

    public function test_it_returns_single_sms_message_for_project_owner(): void
    {
        $apiKey = 'sms_history_single_key';
        $project = Project::factory()->create([
            'api_key_hash' => hash('sha256', $apiKey),
        ]);

        $message = SmsMessage::factory()->create([
            'project_id' => $project->id,
            'status' => SmsStatus::Pending,
        ]);

        $response = $this->withHeaders([
            'X-API-Key' => $apiKey,
        ])->getJson("/api/sms/history/{$message->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $message->id);
    }

    public function test_it_hides_other_project_sms_message(): void
    {
        $ownerApiKey = 'sms_history_owner_key';
        Project::factory()->create([
            'api_key_hash' => hash('sha256', $ownerApiKey),
        ]);

        $foreignMessage = SmsMessage::factory()->create();

        $response = $this->withHeaders([
            'X-API-Key' => $ownerApiKey,
        ])->getJson("/api/sms/history/{$foreignMessage->id}");

        $response->assertNotFound();
    }
}
