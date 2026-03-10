<?php

namespace App\Jobs;

use App\Models\SmsMessage;
use App\Services\Sms\SmsDispatchService;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class SendSmsJob implements ShouldQueue
{
    use Batchable;
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $timeout = 20;

    /**
     * @var array<int, int>
     */
    public array $backoff = [10, 30, 60];

    /**
     * Create a new job instance.
     */
    public function __construct(public readonly int $smsMessageId) {}

    /**
     * Execute the job.
     */
    public function handle(SmsDispatchService $dispatchService): void
    {
        $dispatchService->dispatchById($this->smsMessageId);
    }

    public function failed(?Throwable $exception): void
    {
        $smsMessage = SmsMessage::query()->find($this->smsMessageId);

        if (! $smsMessage) {
            return;
        }

        app(SmsDispatchService::class)->markFailed(
            $smsMessage,
            $exception?->getMessage() ?? 'Queue attempts exceeded without a provider response.'
        );
    }
}
