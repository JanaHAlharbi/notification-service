<?php

namespace App\Http\Middleware;

use App\Models\SourceSystem;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * R-1: Source System Authentication.
 *
 * Only registered, ACTIVE source systems may send events. We accept a
 * simple API key via the `X-API-Key` header (a valid, if minimal, approach
 * for this MVP). We look the key up by its hash - plaintext keys are never
 * persisted anywhere.
 */
class AuthenticateSourceSystem
{
    public function handle(Request $request, Closure $next): Response
    {
        $apiKey = $request->header('X-API-Key');

        if (! $apiKey) {
            return response()->json([
                'error' => 'missing_api_key',
                'message' => 'The X-API-Key header is required.',
            ], 401);
        }

        $sourceSystem = SourceSystem::where('api_key_hash', SourceSystem::hashKey($apiKey))->first();

        if (! $sourceSystem) {
            return response()->json([
                'error' => 'invalid_api_key',
                'message' => 'No source system matches this API key.',
            ], 401);
        }

        if (! $sourceSystem->active) {
            return response()->json([
                'error' => 'inactive_source_system',
                'message' => 'This source system has been deactivated.',
            ], 403);
        }

        // Make the authenticated source system available to the controller.
        $request->attributes->set('source_system', $sourceSystem);

        return $next($request);
    }
}
