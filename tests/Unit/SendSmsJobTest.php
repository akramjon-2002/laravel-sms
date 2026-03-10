<?php

namespace Tests\Unit;

use App\Enums\SmsStatus;
use App\Jobs\SendSmsJob;
use App\Models\Project;
use App\Models\SmsMessage;
use App\Services\Sms\SmsDispatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SendSmsJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_marks_message_as_sent_on_success(): void
    {
        $project = Project::factory()->create([
            'provider' => 'fake',
        ]);

        $smsMessage = SmsMessage::factory()->create([
            'project_id' => $project->id,
            'provider' => 'fake',
            'phone' => '+998901234567',
            'status' => SmsStatus::Pending,
        ]);

        $job = new SendSmsJob($smsMessage->id);
        $job->handle(app(SmsDispatchService::class));

        $smsMessage->refresh();

        $this->assertSame(SmsStatus::Sent, $smsMessage->status);
        $this->assertNotNull($smsMessage->sent_at);
        $this->assertNotNull($smsMessage->provider_message_id);
    }

    public function test_job_marks_message_as_failed_on_provider_failure(): void
    {
        $project = Project::factory()->create([
            'provider' => 'fake',
        ]);

        $smsMessage = SmsMessage::factory()->create([
            'project_id' => $project->id,
            'provider' => 'fake',
            'phone' => '+998901230000',
            'status' => SmsStatus::Pending,
        ]);

        $job = new SendSmsJob($smsMessage->id);
        $job->handle(app(SmsDispatchService::class));

        $smsMessage->refresh();

        $this->assertSame(SmsStatus::Failed, $smsMessage->status);
        $this->assertNotNull($smsMessage->sent_at);
        $this->assertSame('Fake provider simulated a failed delivery.', $smsMessage->error_message);
    }
}
