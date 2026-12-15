<?php

/*
 * Automated tests (shared by all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 * Base for every test. The tests run on their own MySQL database (campus_hub_test), rebuilt and
 * seeded once per run, and every test is rolled back afterwards. Calls between modules still go
 * through the real REST services, but in-process, so they read the same test database.
 */

namespace Tests;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Facility;
use App\Models\Registration;
use App\Models\User;
use App\Support\CampusSettings;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /** Seed the demo data once per run (DatabaseSeeder). */
    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local'); // System settings are saved to a throwaway disk, never the real file
        (fn () => self::$cache = null)->bindTo(null, CampusSettings::class)();
        config(['logging.channels.services.path' => storage_path('logs/testing/services.log')]);
        $this->routeServicesInProcess();
        $this->noticesBefore = DB::table('notifications')->pluck('id')->all();
    }

    /** Notification ids that existed before this test, so notices() shows only new ones. */
    private array $noticesBefore = [];

    /** Refuse to wipe anything but a test database. */
    protected function beforeRefreshingDatabase(): void
    {
        $name = DB::connection()->getDatabaseName();
        if (! str_ends_with($name, '_test')) {
            throw new RuntimeException("Tests must run on a *_test database, not {$name}. Check phpunit.xml.");
        }
    }

    /** ServiceClient calls are answered by this application in-process, through the API middleware. */
    protected function routeServicesInProcess(): void
    {
        Http::fake(function (ClientRequest $request) {
            $parts = parse_url($request->url());
            $uri = $parts['path'].(isset($parts['query']) ? '?'.$parts['query'] : '');
            $outer = $this->app['request'];
            $inner = Request::create($uri, $request->method(), $request->method() === 'GET' ? [] : $request->data(), [], [], [
                'HTTP_X_API_KEY' => $request->header('X-API-KEY')[0] ?? '',
                'HTTP_ACCEPT'    => 'application/json',
                'REMOTE_ADDR'    => '127.0.0.1',
            ]);
            $response = $this->app->make(HttpKernel::class)->handle($inner);
            $this->app->instance('request', $outer);
            Facade::clearResolvedInstance('request');

            return Http::response($response->getContent(), $response->getStatusCode(), ['Content-Type' => 'application/json']);
        });
    }

    /** A seeded user by the part of the email before @, e.g. user('aiman.rahman'). */
    protected function user(string $handle): User
    {
        return User::where('email', 'like', $handle.'@%')->firstOrFail();
    }

    /** Signs in as a seeded user. */
    protected function as(string|User $who): static
    {
        return $this->actingAs($who instanceof User ? $who : $this->user($who));
    }

    /** Active students with no committee seat, no pending club request and no ban, so tests can use them freely. */
    protected function freeStudents(int $count = 1, ?int $notInClub = null): Collection
    {
        return User::where('role', 'student')->where('status', 'active')
            ->whereDoesntHave('student.memberships', fn ($q) => $q->where(fn ($w) => $w->where('status', 'pending')
                ->orWhere(fn ($a) => $a->where('status', 'approved')->where('position', '!=', 'member'))))
            ->when($notInClub, fn ($q) => $q->whereDoesntHave('student.memberships', fn ($m) => $m->where('club_id', $notInClub)))
            ->whereDoesntHave('restrictions', fn ($q) => $q->current())
            ->orderBy('id')->take($count)->get();
    }

    /**
     * Notices a user received during this test, as [title, body, route, params, tone] arrays, oldest first.
     * Two notices sent in the same second have no fixed order, so check those with contains().
     */
    protected function notices(User|int $user): Collection
    {
        return DB::table('notifications')->where('notifiable_id', $user instanceof User ? $user->id : $user)
            ->whereNotIn('id', $this->noticesBefore)->orderBy('created_at')->get()
            ->map(fn ($n) => json_decode($n->data, true))->values();
    }

    /** A bookable facility of a type, open for students. */
    protected function facility(string $type = 'badminton_court'): Facility
    {
        return Facility::where('type', $type)->where('status', 'available')->whereIn('bookable_by', ['student', 'both'])->orderBy('id')->firstOrFail();
    }

    /**
     * The first whole hour from $daysAhead days on, inside opening hours, with nothing booked on the facility
     * or the halls and courts linked to it. With a student, also a day they have no booking of that type.
     */
    protected function freeSlot(Facility $facility, int $daysAhead = 2, int $hours = 1, ?User $student = null): \Carbon\Carbon
    {
        for ($d = $daysAhead; $d <= $daysAhead + 5; $d++) {
            [$oh, $om] = array_map('intval', explode(':', $facility->open_time));
            $open = $oh + ($om > 0 ? 1 : 0);
            $close = (int) substr($facility->close_time, 0, 2);
            $day = now()->addDays($d)->toDateString();
            if ($student && Booking::where('student_id', $student->id)->whereIn('status', Booking::HOLDS_SLOT)->whereDate('start_datetime', $day)->exists()) {
                continue;
            }
            for ($h = max($open, 8); $h + $hours <= $close; $h++) {
                $start = now()->addDays($d)->setTime($h, 0);
                $busy = Booking::whereIn('facility_id', $facility->linkedIds())->whereIn('status', Booking::HOLDS_SLOT)
                    ->where('start_datetime', '<', $start->copy()->addHours($hours))->where('end_datetime', '>', $start)->exists();
                if (! $busy) {
                    return $start;
                }
            }
        }
        throw new RuntimeException("No free slot on {$facility->name}.");
    }

    /** A confirmed personal booking. */
    protected function booking(User $student, Facility $facility, $start, int $hours = 1, string $status = 'confirmed'): Booking
    {
        return Booking::create([
            'facility_id' => $facility->id, 'student_id' => $student->id, 'booking_type' => 'personal',
            'start_datetime' => $start, 'end_datetime' => $start->copy()->addHours($hours), 'status' => $status, 'qr_token' => Str::random(40),
        ]);
    }

    /** An approved club event with a confirmed venue booking. */
    protected function event(int $clubId = 1, $start = null, array $attrs = []): Event
    {
        $start ??= now()->addDays(3)->setTime(14, 0);
        $hall = Facility::where('type', 'room')->where('status', 'available')->orderByDesc('capacity')->firstOrFail();
        $venue = Booking::create(['facility_id' => $hall->id, 'booking_type' => 'club', 'start_datetime' => $start, 'end_datetime' => $start->copy()->addHours(2),
            'status' => 'confirmed', 'qr_token' => Str::random(40)]);
        $event = Event::create($attrs + ['club_id' => $clubId, 'title' => 'Test event '.Str::random(5), 'description' => 'For tests', 'category' => 'sports',
            'start_datetime' => $start, 'end_datetime' => $start->copy()->addHours(2), 'quota' => 10, 'budget' => 0, 'merit_points' => 3,
            'status' => 'approved', 'venue_booking_id' => $venue->id]);
        $venue->update(['event_id' => $event->id]);

        return $event;
    }

    protected function register(Event $event, User $student, string $status = 'registered'): Registration
    {
        return Registration::create(['event_id' => $event->id, 'student_id' => $student->id, 'qr_token' => Str::random(40), 'status' => $status, 'registered_at' => now()]);
    }

    /** Calls a REST service the way another module would, with the key and envelope fields. */
    protected function api(string $method, string $path, array $data = [], ?string $key = null)
    {
        $data += ['requestID' => (string) Str::uuid(), 'timeStamp' => now()->format('Y-m-d H:i:s')];
        $headers = ['X-API-KEY' => $key ?? (string) CampusSettings::get('api_key'), 'Accept' => 'application/json'];

        return $method === 'GET'
            ? $this->withHeaders($headers)->getJson('/api/v1/'.$path.'?'.http_build_query($data))
            : $this->withHeaders($headers)->postJson('/api/v1/'.$path, $data);
    }
}
