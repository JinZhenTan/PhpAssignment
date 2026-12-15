<?php

/*
 * Shared web-service helper (all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 */

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * IFA response envelope shared by every module's web service.
 * status: S = success, F = fail (business rule), E = error (system or bad request).
 */
class ApiResponse
{
    public static function success(array $data = [], ?Request $request = null): JsonResponse
    {
        return self::make('S', null, $data, 200, $request);
    }

    public static function fail(string $message, array $data = [], ?Request $request = null): JsonResponse
    {
        return self::make('F', $message, $data, 200, $request);
    }

    public static function error(string $message, int $http = 400, ?Request $request = null): JsonResponse
    {
        return self::make('E', $message, [], $http, $request);
    }

    private static function make(string $status, ?string $message, array $data, int $http, ?Request $request): JsonResponse
    {
        $request ??= request();
        $body = [
            'status'    => $status,
            'timeStamp' => now()->format('Y-m-d H:i:s'),
            'requestID' => $request?->input('requestID'),
        ];
        if ($message !== null) {
            $body['message'] = $message;
        }

        return response()->json(array_merge($body, $data), $http);
    }
}
