<?php

namespace App\Http\Resources;

use App\Enums\SmsStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SmsMessageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status instanceof SmsStatus
            ? $this->status->value
            : $this->status;

        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'phone' => $this->phone,
            'message' => $this->message,
            'status' => $status,
            'provider' => $this->provider,
            'provider_message_id' => $this->provider_message_id,
            'provider_response' => $this->provider_response,
            'error_message' => $this->error_message,
            'created_at' => $this->created_at?->toIso8601String(),
            'sent_at' => $this->sent_at?->toIso8601String(),
        ];
    }
}
