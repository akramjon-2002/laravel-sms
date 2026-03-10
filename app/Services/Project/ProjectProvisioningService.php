<?php

namespace App\Services\Project;

use App\Models\Project;
use Illuminate\Support\Str;

class ProjectProvisioningService
{
    /**
     * @param  array{name:string,description?:string|null,provider:string,is_active?:bool}  $payload
     * @return array{project: Project, api_key: string}
     */
    public function create(array $payload): array
    {
        $apiKey = $this->generateUniqueApiKey();

        $project = Project::query()->create([
            'name' => $payload['name'],
            'description' => $payload['description'] ?? null,
            'provider' => $payload['provider'],
            'is_active' => $payload['is_active'] ?? true,
            'api_key_hash' => hash('sha256', $apiKey),
        ]);

        return [
            'project' => $project,
            'api_key' => $apiKey,
        ];
    }

    /**
     * @param  array{name?:string,description?:string|null,provider?:string,is_active?:bool}  $payload
     */
    public function update(Project $project, array $payload): Project
    {
        $project->fill($payload);
        $project->save();

        return $project->refresh();
    }

    private function generateUniqueApiKey(): string
    {
        do {
            $plainApiKey = 'sms_'.Str::random(48);
            $apiKeyHash = hash('sha256', $plainApiKey);
        } while (Project::query()->where('api_key_hash', $apiKeyHash)->exists());

        return $plainApiKey;
    }
}
