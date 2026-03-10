<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SendSmsRequest;
use App\Models\Project;
use App\Services\Sms\SmsMessageCreator;
use Illuminate\Http\JsonResponse;

class SmsController extends Controller
{
    public function send(
        SendSmsRequest $request,
        SmsMessageCreator $smsMessageCreator
    ): JsonResponse {
        /** @var Project|null $project */
        $project = $request->attributes->get('project');

        if (! $project) {
            return response()->json([
                'message' => 'Invalid API key.',
            ], 401);
        }

        $payload = $request->validated();
        $createdMessages = $smsMessageCreator->createPendingMessages(
            $project,
            $payload['phones'],
            $payload['message']
        );

        return response()->json([
            'message' => 'SMS messages queued.',
            'data' => [
                'project_id' => $project->id,
                'provider' => $project->provider,
                'queued_count' => $createdMessages->count(),
                'sms_ids' => $createdMessages->pluck('id')->values(),
            ],
        ], 202);
    }
}
