<?php

namespace App\Http\Middleware;

use App\Models\Project;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveProjectFromApiKey
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $headerName = (string) config('sms.api_key_header', 'X-API-Key');
        $apiKey = $request->header($headerName, $request->input('api_key'));

        if (! is_string($apiKey) || $apiKey === '') {
            return response()->json([
                'message' => 'Invalid API key.',
            ], 401);
        }

        $project = Project::query()
            ->where('api_key_hash', hash('sha256', $apiKey))
            ->where('is_active', true)
            ->first();

        if (! $project) {
            return response()->json([
                'message' => 'Invalid API key.',
            ], 401);
        }

        $request->attributes->set('project', $project);

        return $next($request);
    }
}
