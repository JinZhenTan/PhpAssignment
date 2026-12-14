<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use App\Support\CampusSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Internal service-to-service auth: every /api/v1 call must carry the shared
 * X-API-KEY header, plus the IFA requestID and timeStamp fields.
 */
class VerifyApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) CampusSettings::get('api_key');
        if ($key === '' || ! hash_equals($key, (string) $request->header('X-API-KEY'))) {
            return ApiResponse::error('Invalid or missing API key', 401);
        }
        if (! $request->filled('requestID') || ! $request->filled('timeStamp')) {
            return ApiResponse::error('requestID and timeStamp are required', 422);
        }

        return $next($request);
    }
}
