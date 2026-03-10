<?php

namespace App\Services\Sms;

use App\Data\SmsPayload;
use App\Enums\SmsStatus;
use App\Exceptions\UnsupportedSmsProviderException;
use App\Models\SmsMessage;
use Psr\Log\LoggerInterface;
use Throwable;

class SmsDispatchService
{
    public function __construct(
        private readonly SmsProviderFactory $providerFactory,
        private readonly LoggerInterface $logger,
    ) {}

    public function dispatchById(int $smsMessageId): void
    {
        $smsMessage = SmsMessage::query()
            ->with('project')
            ->find($smsMessageId);

        if (! $smsMessage) {
            return;
        }

        $this->dispatch($smsMessage);
    }

    public function dispatch(SmsMessage $smsMessage): void
    {
        if ($smsMessage->status !== SmsStatus::Pending) {
            return;
        }

        if (! $smsMessage->project) {
            $this->markFailed($smsMessage, 'Project not found for SMS message.');

            return;
        }

        try {
            $provider = $this->providerFactory->make($smsMessage->provider);

            $result = $provider->send(
                new SmsPayload(
                    projectId: $smsMessage->project_id,
                    phone: $smsMessage->phone,
                    message: $smsMessage->message,
                )
            );

            if ($result->success) {
                $status = in_array($result->status, SmsStatus::values(), true)
                    ? $result->status
                    : SmsStatus::Sent->value;

                $smsMessage->update([
                    'status' => $status,
                    'provider_message_id' => $result->providerMessageId,
                    'provider_response' => $result->response,
                    'error_message' => null,
                    'sent_at' => now(),
                ]);

                return;
            }

            $this->markFailed(
                $smsMessage,
                $result->error ?? 'Provider returned an unsuccessful response.',
                $result->response
            );
        } catch (UnsupportedSmsProviderException $exception) {
            $this->markFailed($smsMessage, $exception->getMessage());
        } catch (Throwable $exception) {
            $this->logger->warning('SMS provider temporary error.', [
                'sms_message_id' => $smsMessage->id,
                'provider' => $smsMessage->provider,
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>|null  $providerResponse
     */
    public function markFailed(
        SmsMessage $smsMessage,
        string $error,
        ?array $providerResponse = null
    ): void {
        $smsMessage->update([
            'status' => SmsStatus::Failed,
            'error_message' => $error,
            'provider_response' => $providerResponse,
            'sent_at' => now(),
        ]);
    }
}
