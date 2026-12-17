<?php

/*
 * Shared web-service helper (all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 */

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Calls a teammate's web service over real HTTP (through Apache at SERVICE_BASE_URL).
 * Adds requestID, timeStamp and the X-API-KEY header, and logs every call to the
 * "services" log channel as demo evidence.
 */
class ServiceClient
{
    public static function get(string $path, array $query = []): array
    {
        return self::send('GET', $path, $query);
    }

    public static function post(string $path, array $body = []): array
    {
        return self::send('POST', $path, $body);
    }

    private static function send(string $method, string $path, array $payload): array
    {
        $payload = array_merge([
            'requestID' => (string) Str::uuid(),
            'timeStamp' => now()->format('Y-m-d H:i:s'),
        ], $payload);
        $url = rtrim(CampusSettings::get('service_base_url'), '/').'/api/v1/'.ltrim($path, '/');

        try {
            $http = Http::withHeaders(['X-API-KEY' => (string) CampusSettings::get('api_key'), 'Accept' => 'application/json'])
                ->timeout(10);
            $response = $method === 'GET' ? $http->get($url, $payload) : $http->post($url, $payload);
            $json = $response->json() ?? ['status' => 'E', 'message' => "No JSON from $url (HTTP {$response->status()}). Check APP_URL in .env matches the project folder."];
        } catch (Throwable $e) {
            $json = ['status' => 'E', 'message' => 'Service unavailable: '.$e->getMessage(), 'timeStamp' => now()->format('Y-m-d H:i:s')];
        }

        Log::channel('services')->info("$method $url", ['request' => $payload, 'response' => $json]);

        return $json;
    }

    public static function ok(array $response): bool
    {
        return ($response['status'] ?? null) === 'S';
    }
}
