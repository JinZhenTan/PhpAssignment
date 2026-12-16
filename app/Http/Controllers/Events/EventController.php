<?php

/*
 * Module 6: Event Registration, Attendance and Merit
 * Author: Tang Jun Ping (Member C)
 * Student side: browse events, register (waitlist when full), ticket, cancel, merit record.
 */

namespace App\Http\Controllers\Events;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\MeritRecord;
use App\Models\Registration;
use App\Services\EventService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use App\Support\ListSort;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    public const CATEGORIES = ['sports' => 'Sports', 'academic' => 'Academic', 'cultural' => 'Cultural', 'community' => 'Community'];

    public function __construct(private EventService $events) {}

    public function index(Request $request): View
    {
        $this->events->completeFinished();
        $tab = in_array($request->query('tab'), ['registered', 'past'], true) ? $request->query('tab') : 'open';
        $me = $request->user()->id;

        $category = array_key_exists((string) $request->query('category'), self::CATEGORIES) ? $request->query('category') : null;
        $search = trim((string) $request->query('q', ''));
        $query = Event::with(['club', 'venueBooking.facility'])
            ->withCount(['registrations as taken' => fn ($q) => $q->where('status', 'registered'), 'registrations as waiting' => fn ($q) => $q->where('status', 'waitlisted')])
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', \App\Support\Like::contains($search))->orWhereHas('club', fn ($c) => $c->where('name', 'like', \App\Support\Like::contains($search)))));
        $events = match ($tab) {
            'open'       => $query->where('status', 'approved')->where('start_datetime', '>', now())
                ->whereHas('venueBooking', fn ($q) => $q->where('status', 'confirmed'))->orderBy('start_datetime')->get(),
            'registered' => $query->whereHas('registrations', fn ($q) => $q->where('student_id', $me)->whereIn('status', ['registered', 'waitlisted']))
                ->whereIn('status', ['approved'])->orderBy('start_datetime')->get(),
            'past'       => $query->where('status', 'completed')->whereHas('registrations', fn ($q) => $q->where('student_id', $me))->latest('start_datetime')->get(),
        };
        $open = $request->query('places') === 'open';
        $sort = ListSort::from($request, ['date' => ['Date', 'date'], 'title' => ['Name', 'text'], 'places' => ['Places left', 'number'], 'merit' => ['Merit', 'number']],
            'date', $tab === 'past' ? 'desc' : 'asc');
        $events = $sort->collection($events->when($open, fn ($c) => $c->filter(fn ($e) => $e->taken < $e->quota)), [
            'date'   => fn ($e) => $e->start_datetime->timestamp,
            'title'  => fn ($e) => $e->title,
            'places' => fn ($e) => $e->quota - $e->taken,
            'merit'  => fn ($e) => $e->merit_points,
        ]);
        $mine = Registration::where('student_id', $me)->whereIn('event_id', $events->pluck('id'))->get()->keyBy('event_id');
        $registeredCount = Registration::where('student_id', $me)->whereIn('status', ['registered', 'waitlisted'])->whereHas('event', fn ($q) => $q->where('status', 'approved'))->count();

        return view('events.index', compact('tab', 'events', 'mine', 'registeredCount', 'category', 'search', 'sort', 'open') + ['categories' => self::CATEGORIES]);
    }

    public function show(Request $request, Event $event): View
    {
        $mine = Registration::where('event_id', $event->id)->where('student_id', $request->user()->id)->first();
        // A called-off event stays visible to the students who had a place, so the notice they got leads somewhere.
        abort_unless(in_array($event->status, ['approved', 'completed'], true) || ($event->status === 'cancelled' && $mine), 404);
        $event->load('club', 'venueBooking.facility')->loadCount(['registrations as taken' => fn ($q) => $q->where('status', 'registered')]);
        $venue = $this->events->venueBooking($event);

        return view('events.show', [
            'event' => $event, 'venue' => $venue,
            'blocker' => $event->status === 'cancelled' ? 'This event is cancelled.' : $this->events->registrationBlocker($event, $venue),
            'mine' => $mine,
            'contact' => $event->club->president()?->student->user->name,
        ]);
    }

    public function register(Request $request, Event $event): RedirectResponse
    {
        if ($blocker = $this->events->registrationBlocker($event, $this->events->venueBooking($event))) {
            return back()->withErrors(['event' => $blocker]);
        }
        try {
            $reg = $this->events->register($event, $request->user());
        } catch (\RuntimeException $e) {
            return back()->withErrors(['event' => $e->getMessage()]);
        }

        return redirect()->route('events.ticket', $reg)->with('status', $reg->status === 'registered'
            ? 'You are registered. Show this ticket at the door.'
            : 'The event is full. You are on the waitlist and move up automatically if someone cancels.');
    }

    public function ticket(Request $request, Registration $registration): View
    {
        abort_unless($registration->student_id === $request->user()->id, 404);
        $registration->load('event.club', 'event.venueBooking.facility', 'student.user', 'attendance.meritRecord');
        $writer = new Writer(new ImageRenderer(new RendererStyle(220, 1), new SvgImageBackEnd()));

        return view('events.ticket', [
            'reg' => $registration,
            'qr' => $registration->status === 'registered' && ! $registration->attendance ? $writer->writeString($registration->qr_token) : null,
        ]);
    }

    public function cancel(Request $request, Registration $registration): RedirectResponse
    {
        abort_unless($registration->student_id === $request->user()->id && $registration->status !== 'cancelled', 404);
        try {
            $this->events->cancelRegistration($registration->load('event', 'attendance'));
        } catch (\RuntimeException $e) {
            return back()->withErrors(['event' => $e->getMessage()]);
        }

        return redirect()->route('events.index')->with('status', 'Registration cancelled.');
    }

    public function merit(Request $request): View
    {
        $records = MeritRecord::with('attendance.registration.event.club')->where('student_id', $request->user()->id)->latest('awarded_at')->get();
        $semesterStart = now()->month >= 7 ? now()->startOfYear()->addMonths(6) : now()->startOfYear();

        // Totals always count every record; the table below can be filtered and sorted.
        $sort = ListSort::from($request, ['date' => ['Date', 'date'], 'event' => ['Event', 'text'], 'club' => ['Club', 'text'], 'points' => ['Points', 'number']], 'date', 'desc');
        $category = array_key_exists((string) $request->query('category'), self::CATEGORIES) ? $request->query('category') : null;
        $shown = $sort->collection($records->when($category, fn ($c) => $c->filter(fn ($r) => $r->attendance->registration->event->category === $category)), [
            'date'   => fn ($r) => $r->awarded_at->timestamp,
            'event'  => fn ($r) => $r->attendance->registration->event->title,
            'club'   => fn ($r) => $r->attendance->registration->event->club->name,
            'points' => fn ($r) => $r->points,
        ]);

        return view('events.merit', [
            'records' => $records,
            'shown' => $shown,
            'sort' => $sort,
            'category' => $category,
            'categories' => self::CATEGORIES,
            'total' => $records->sum('points'),
            'semester' => $records->where('awarded_at', '>=', $semesterStart)->sum('points'),
            'bonus' => $records->sum(fn ($r) => max(0, $r->points - $r->attendance->registration->event->merit_points)),
        ]);
    }
}
