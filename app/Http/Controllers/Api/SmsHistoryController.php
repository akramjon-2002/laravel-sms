<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SmsHistoryRequest;
use App\Http\Resources\SmsMessageResource;
use App\Models\Project;
use App\Models\SmsMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SmsHistoryController extends Controller
{
    public function index(SmsHistoryRequest $request): AnonymousResourceCollection
    {
        /** @var Project|null $project */
        $project = $request->attributes->get('project');

        abort_unless($project, 401, 'Invalid API key.');

        $query = SmsMessage::query()
            ->where('project_id', $project->id)
            ->latest();

        $validated = $request->validated();

        if (isset($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (isset($validated['phone'])) {
            $query->where('phone', $validated['phone']);
        }

        if (isset($validated['date_from'])) {
            $query->whereDate('created_at', '>=', $validated['date_from']);
        }

        if (isset($validated['date_to'])) {
            $query->whereDate('created_at', '<=', $validated['date_to']);
        }

        $perPage = $validated['per_page'] ?? (int) config('sms.history_default_per_page', 20);
        $messages = $query->paginate($perPage)->withQueryString();

        return SmsMessageResource::collection($messages);
    }

    public function show(Request $request, SmsMessage $smsMessage): SmsMessageResource
    {
        /** @var Project|null $project */
        $project = $request->attributes->get('project');

        abort_if(! $project || $smsMessage->project_id !== $project->id, 404);

        return new SmsMessageResource($smsMessage);
    }
}
