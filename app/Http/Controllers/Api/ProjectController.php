<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use App\Services\Project\ProjectProvisioningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProjectController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $projects = Project::query()
            ->latest()
            ->paginate(20);

        return ProjectResource::collection($projects);
    }

    public function store(
        StoreProjectRequest $request,
        ProjectProvisioningService $projectProvisioningService
    ): JsonResponse {
        $result = $projectProvisioningService->create($request->validated());

        return response()->json([
            'data' => (new ProjectResource($result['project']))->resolve(),
            'meta' => [
                'api_key' => $result['api_key'],
            ],
        ], 201);
    }

    public function update(
        UpdateProjectRequest $request,
        Project $project,
        ProjectProvisioningService $projectProvisioningService
    ): ProjectResource {
        $updatedProject = $projectProvisioningService->update($project, $request->validated());

        return new ProjectResource($updatedProject);
    }
}
