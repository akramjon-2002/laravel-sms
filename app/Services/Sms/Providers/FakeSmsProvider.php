<?php

namespace App\Services\Sms\Providers;

use App\Contracts\SmsProviderInterface;
use App\Data\SmsPayload;
use App\Data\SmsSendResult;
use App\Enums\SmsStatus;
use Illuminate\Support\Str;

class FakeSmsProvider implements SmsProviderInterface
{
    public function send(SmsPayload $payload): SmsSendResult
    {
        $shouldFail = str_ends_with($payload->phone, '0000');

        if ($shouldFail) {
            return SmsSendResult::failure(
                error: 'Fake provider simulated a failed delivery.',
                status: SmsStatus::Failed->value,
                response: [
                    'provider' => 'fake',
                    'phone' => $payload->phone,
                ]
            );
        }

        return SmsSendResult::success(
            status: SmsStatus::Sent->value,
            providerMessageId: (string) Str::uuid(),
            response: [
                'provider' => 'fake',
                'accepted_at' => now()->toIso8601String(),
            ]
        );
    }
}
