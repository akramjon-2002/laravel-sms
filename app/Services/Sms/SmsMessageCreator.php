<?php

namespace App\Services\Sms;

use App\Enums\SmsStatus;
use App\Jobs\SendSmsJob;
use App\Models\Project;
use App\Models\SmsMessage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SmsMessageCreator
{
    /**
     * @param  array<int, string>  $phones
     * @return Collection<int, SmsMessage>
     */
    public function createPendingMessages(Project $project, array $phones, string $message): Collection
    {
        /** @var Collection<int, SmsMessage> $createdMessages */
        $createdMessages = DB::transaction(function () use ($project, $phones, $message): Collection {
            $messages = collect();

            foreach ($phones as $phone) {
                $messages->push(
                    SmsMessage::query()->create([
                        'project_id' => $project->id,
                        'phone' => $phone,
                        'message' => $message,
                        'status' => SmsStatus::Pending,
                        'provider' => $project->provider,
                    ])
                );
            }

            return $messages;
        });

        foreach ($createdMessages as $createdMessage) {
            SendSmsJob::dispatch($createdMessage->id)->afterCommit();
        }

        return $createdMessages;
    }
}
