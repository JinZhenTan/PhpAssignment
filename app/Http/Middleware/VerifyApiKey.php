<?php

/*
 * Shared web-service middleware (all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 */

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use App\Support\CampusSettings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Internal service-to-service auth: every /api/v1 call must carry the shared
 * X-API-KEY header, plus the IFA requestID and timeStamp fields.
 * Every call that reaches the API is written to the services log on the receiving
 * side as well, so calls from Postman or another system can be traced too.
 * The key itself is never logged.
 */
class VerifyApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $this->check($request, $next);
        $body = json_decode((string) $response->getContent(), true) ?: [];
        Log::channel('services')->info('received '.$request->method().' /'.$request->path(), [
            'requestID' => $request->input('requestID'),
            'timeStamp' => $request->input('timeStamp'),
            'from'      => $request->ip(),
            'http'      => $response->getStatusCode(),
            'status'    => $body['status'] ?? null,
            'message'   => ($body['status'] ?? 'S') === 'S' ? null : ($body['message'] ?? null),
        ]);

        return $response;
    }

    private function check(Request $request, Closure $next): Response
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
