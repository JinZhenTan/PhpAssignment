<?php

/*
 * Web services (shared by all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 * Admin view of the 11 IFA services: how often each was called, how it answered, and a live check.
 * It reads the services log that ServiceClient writes, so it shows real traffic between the modules.
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Club;
use App\Models\Event;
use App\Models\Facility;
use App\Models\Student;
use App\Support\ServiceClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class ServiceMonitorController extends Controller
{
    /** The 11 services: [name, method, path pattern, owner module, IFA document]. */
    public const SERVICES = [
        ['getUserInfo', 'GET', 'users/{id}', 'Module 1', '01-getUserInfo.md'],
        ['checkUserRestriction', 'GET', 'users/{id}/restrictions', 'Module 1', '02-checkUserRestriction.md'],
        ['createRestriction', 'POST', 'restrictions', 'Module 1', '03-createRestriction.md'],
        ['getClubMembers', 'GET', 'clubs/{id}/members', 'Module 2', '04-getClubMembers.md'],
        ['checkAvailability', 'GET', 'facilities/{id}/availability', 'Module 3', '05-checkAvailability.md'],
        ['createBooking', 'POST', 'bookings', 'Module 4', '06-createBooking.md'],
        ['getBookingDetails', 'GET', 'bookings/{id}', 'Module 4', '07-getBookingDetails.md'],
        ['getEventDetails', 'GET', 'events/{id}', 'Module 5', '08-getEventDetails.md'],
        ['getMeritSummary', 'GET', 'students/{id}/merit', 'Module 6', '09-getMeritSummary.md'],
        ['getEquipmentAvailability', 'GET', 'equipment/availability', 'Module 7', '10-getEquipmentAvailability.md'],
        ['getActiveLoans', 'GET', 'students/{id}/loans', 'Module 8', '11-getActiveLoans.md'],
    ];

    public function index(Request $request): View
    {
        $days = in_array((int) $request->query('days'), [1, 7, 30], true) ? (int) $request->query('days') : 7;
        $calls = $this->calls($days);
        $stats = [];
        foreach (self::SERVICES as [$name]) {
            $mine = $calls->where('service', $name);
            $stats[$name] = [
                'total' => $mine->count(),
                'S' => $mine->where('status', 'S')->count(), 'F' => $mine->where('status', 'F')->count(), 'E' => $mine->where('status', 'E')->count(),
                'last' => $mine->first(),
            ];
        }
        $status = $request->query('only');

        return view('admin.services.index', [
            'services' => self::SERVICES, 'stats' => $stats, 'days' => $days,
            'recent' => $calls->when(in_array($status, ['S', 'F', 'E'], true), fn ($c) => $c->where('status', $status))->take(40),
            'total' => $calls->count(), 'errorCount' => $calls->where('status', 'E')->count(), 'only' => $status,
            'checks' => session('checks'),
        ]);
    }

    /** Calls every read service once with real ids, through Apache, and reports how each answered. */
    public function check(): RedirectResponse
    {
        $student = Student::value('user_id');
        $ids = [
            'users/{id}' => $student, 'users/{id}/restrictions' => $student, 'students/{id}/merit' => $student, 'students/{id}/loans' => $student,
            'clubs/{id}/members' => Club::where('status', 'approved')->value('id'),
            'facilities/{id}/availability' => Facility::where('status', 'available')->value('id'),
            'bookings/{id}' => Booking::value('id'), 'events/{id}' => Event::value('id'),
        ];
        $checks = [];
        foreach (self::SERVICES as [$name, $method, $pattern]) {
            if ($method === 'POST') {
                $checks[$name] = ['status' => '-', 'message' => 'Not run: it would change data. It is checked by its own module.', 'ms' => null];
                continue;
            }
            $query = match ($pattern) {
                'facilities/{id}/availability' => ['startDateTime' => now()->addDay()->setTime(10, 0)->format('Y-m-d H:i:s'), 'endDateTime' => now()->addDay()->setTime(11, 0)->format('Y-m-d H:i:s')],
                'users/{id}/restrictions'      => ['type' => 'booking_ban'],
                default                        => [],
            };
            $started = microtime(true);
            $res = ServiceClient::get(str_replace('{id}', (string) ($ids[$pattern] ?? 0), $pattern), $query);
            $checks[$name] = ['status' => $res['status'] ?? 'E', 'message' => $res['message'] ?? null, 'ms' => (int) round((microtime(true) - $started) * 1000)];
        }

        return back()->with('checks', $checks)->with('status', collect($checks)->where('status', 'S')->count().' of 9 read services answered S.');
    }

    /** Parses the client-side lines ("GET http://.../api/v1/...") of the services log, newest first. */
    private function calls(int $days)
    {
        $lines = [];
        for ($d = 0; $d < $days; $d++) {
            $file = storage_path('logs/services-'.now()->subDays($d)->format('Y-m-d').'.log');
            if (File::exists($file)) {
                // Read at most the last 2 MB of a day so a busy log cannot slow the page.
                $size = filesize($file);
                $fh = fopen($file, 'r');
                fseek($fh, max(0, $size - 2_000_000));
                $text = stream_get_contents($fh);
                fclose($fh);
                array_push($lines, ...array_reverse(explode("\n", $text)));
            }
        }
        $calls = [];
        foreach ($lines as $line) {
            if (! preg_match('#^\[([^\]]+)\] \w+\.\w+: (GET|POST) \S*/api/v1/(\S+) (\{.*\})\s*$#', $line, $m)) {
                continue;
            }
            $path = strtok($m[3], '?');
            $data = json_decode($m[4], true) ?: [];
            $calls[] = [
                'at' => $m[1], 'method' => $m[2], 'path' => $path, 'service' => $this->serviceFor($m[2], $path),
                'status' => $data['response']['status'] ?? 'E', 'message' => $data['response']['message'] ?? null,
                'requestID' => $data['request']['requestID'] ?? null,
            ];
        }

        return collect($calls);
    }

    private function serviceFor(string $method, string $path): string
    {
        foreach (self::SERVICES as [$name, $m, $pattern]) {
            if ($m === $method && preg_match('#^'.str_replace('\{id\}', '\d+', preg_quote($pattern, '#')).'$#', $path)) {
                return $name;
            }
        }

        return 'other';
    }
}
