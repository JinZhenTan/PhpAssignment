<?php

/*
 * Modules 3 and 4: Facility Management, Facility Booking
 * Author: Tan Jin Zhen (Member B)
 * Facility staff: facilities list and edit, venue requests from clubs,
 * check-in scanner. Consumes Member C's getEventDetails on venue requests.
 */

namespace App\Http\Controllers\Facilities;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\FacilityClosure;
use Carbon\Carbon;
use App\Patterns\State\InvalidBookingTransition;
use App\Services\BookingService;
use App\Services\EventService;
use App\Support\CampusSettings;
use App\Support\Notify;
use App\Support\ServiceClient;
use Illuminate\Http\RedirectResponse;
use App\Support\ListSort;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use App\Support\Images;

class FacilityAdminController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function index(Request $request): View
    {
        $sort = ListSort::from($request, ['name' => ['Facility', 'text'], 'type' => ['Type', 'text'], 'venue' => ['Venue', 'number'], 'status' => ['Status', 'text']], 'venue');
        $facilities = Facility::with('parent')
            ->when($request->filled('venue'), fn ($q) => $q->where('location', $request->venue))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type));
        $sort->apply($facilities, [
            'name'   => 'name',
            'type'   => 'type',
            'venue'  => fn ($q, $dir) => $q->orderByRaw("CAST(location AS UNSIGNED) {$dir}")->orderBy('parent_id'),
            'status' => 'status',
        ])->orderBy('name');

        return view('facilities.index', [
            'sort' => $sort,
            'types' => Facility::distinct()->orderBy('type')->pluck('type')->mapWithKeys(fn ($t) => [$t => CampusSettings::get("facility_types.{$t}", ucfirst(str_replace('_', ' ', $t)))])->all(),
            'facilities' => $facilities->get(),
            'venues' => CampusSettings::get('venues'),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Facility(['open_time' => '08:00', 'close_time' => '22:00', 'max_hours_per_booking' => CampusSettings::rule('booking_max_hours'), 'advance_days' => CampusSettings::rule('booking_advance_days'), 'capacity' => 1, 'bookable_by' => 'student', 'status' => 'available']));
    }

    public function edit(Facility $facility): View
    {
        return $this->form($facility);
    }

    private function form(Facility $facility): View
    {
        return view('facilities.edit', [
            'facility' => $facility,
            'types' => CampusSettings::get('facility_types'),
            'venues' => CampusSettings::get('venues'),
            'parents' => Facility::whereNull('parent_id')->whereKeyNot($facility->id)->orderBy('name')->get(),
            // Planned maintenance still to come or running now; past ones drop off.
            'closures' => $facility->exists ? $facility->closures()->where('ends_at', '>', now())->orderBy('starts_at')->get() : collect(),
        ]);
    }

    /** Plans a maintenance window: the facility cannot be booked inside it and opens again by itself after it. */
    public function storeClosure(Request $request, Facility $facility): RedirectResponse
    {
        $data = $request->validate([
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_date'   => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'end_time'   => ['required', 'date_format:H:i'],
            'reason'     => ['required', 'string', 'min:5', 'max:200'],
        ], ['reason.min' => 'Say what work is planned (at least 5 characters).']);
        $start = Carbon::parse($data['start_date'].' '.$data['start_time']);
        $end = Carbon::parse($data['end_date'].' '.$data['end_time']);
        if ($end->lte($start)) {
            return back()->withInput()->withErrors(['closure' => 'The closure must end after it starts.']);
        }
        if ($end->gt(now()->addDays(90))) {
            return back()->withInput()->withErrors(['closure' => 'Plan closures up to 90 days ahead.']);
        }
        if (FacilityClosure::overlapping([$facility->id], $start, $end)->exists()) {
            return back()->withInput()->withErrors(['closure' => 'This overlaps a closure already planned. Change that one instead.']);
        }
        [$closure, $cancelled] = $this->bookings->scheduleClosure($facility, $start, $end, $data['reason'], $request->user()->id);

        return back()->with('status', "Closure planned for {$closure->window()}. {$cancelled} ".\Illuminate\Support\Str::plural('booking', $cancelled).' inside it cancelled; the students were told and it does not count as a no-show.');
    }

    /** Calls off a planned closure; the hours become bookable again. Bookings already cancelled stay cancelled. */
    public function destroyClosure(Facility $facility, FacilityClosure $closure): RedirectResponse
    {
        abort_unless($closure->facility_id === $facility->id, 404);
        $closure->delete();

        return back()->with('status', 'Closure removed. Those hours can be booked again.');
    }

    private function rules(?Facility $facility = null): array
    {
        return [
            'name'                  => ['required', 'string', 'max:100', Rule::unique('facilities')->where('location', request('location'))->ignore($facility?->id)],
            'type'                  => ['required', Rule::in(array_keys(CampusSettings::get('facility_types')))],
            'location'              => ['required', Rule::in(array_map('strval', array_keys(CampusSettings::get('venues'))))],
            'parent_id'             => ['nullable', 'exists:facilities,id', Rule::notIn([$facility?->id])],
            'capacity'              => ['required', 'integer', 'between:1,2000'],
            'bookable_by'           => ['required', 'in:student,club,both'],
            'open_time'             => ['required', 'date_format:H:i'],
            'close_time'            => ['required', 'date_format:H:i', 'after:open_time'],
            'max_hours_per_booking' => ['required', 'integer', 'between:1,12'],
            'advance_days'          => ['required', 'integer', 'between:1,60'],
            'status'                => ['required', 'in:available,under_maintenance,inactive'],
        ];
    }

    /** A court sits in a top-level hall at the same venue, and a hall with courts cannot itself go inside another. */
    private function parentProblem(array $data, ?Facility $facility = null): ?string
    {
        if (! $data['parent_id']) {
            return null;
        }
        $parent = Facility::find($data['parent_id']);

        return match (true) {
            (string) $parent->location !== (string) $data['location'] => 'A court must be inside a hall at the same venue.',
            $parent->parent_id !== null                               => $parent->name.' is itself inside '.$parent->parent->name.'. Choose the hall.',
            $facility && $facility->children()->exists()              => $facility->name.' has courts inside it, so it cannot go inside another facility.',
            default                                                   => null,
        };
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules());
        $request->validate(['image' => Images::rule()]);
        if ($problem = $this->parentProblem($data)) {
            return back()->withInput()->withErrors(['parent_id' => $problem]);
        }
        $facility = Facility::create($data);
        Images::apply($request, $facility, 'facilities');

        return redirect()->route('facilities.index')->with('status', $facility->name.' added. It is on the campus map now.');
    }

    public function update(Request $request, Facility $facility): RedirectResponse
    {
        $data = $request->validate($this->rules($facility));
        $request->validate(['image' => Images::rule()]);
        if ($problem = $this->parentProblem($data, $facility)) {
            return back()->withInput()->withErrors(['parent_id' => $problem]);
        }
        Images::apply($request, $facility, 'facilities');
        $closing = $facility->status === 'available' && $data['status'] !== 'available';
        $cancelled = DB::transaction(function () use ($facility, $data, $closing) {
            $facility->update($data);

            // Students must not become no-shows for a facility that was closed under them.
            return $closing ? $this->bookings->closeFacility($facility, $facility->name.' is '.str_replace('_', ' ', $data['status']).'.') : 0;
        });

        return back()->with('status', 'Saved. Changes apply to new bookings only.'.($closing ? " {$cancelled} future ".\Illuminate\Support\Str::plural('booking', $cancelled)." cancelled; they do not count as no-shows." : ''));
    }

    public function venueRequests(Request $request): View
    {
        app(\App\Services\EventService::class)->completeFinished(); // drops requests for events that were never decided
        $tab = in_array($request->query('tab'), ['confirmed', 'rejected'], true) ? $request->query('tab') : 'pending';
        $sort = ListSort::from($request, ['date' => ['Venue and time', 'date'], 'venue' => ['Venue', 'text'], 'asked' => ['Asked on', 'date']],
            'date', $tab === 'pending' ? 'asc' : 'desc');
        $requests = $sort->apply(Booking::with('facility')->where('booking_type', 'club')->where('status', $tab), [
            'date'  => 'start_datetime',
            'venue' => fn ($q, $dir) => $q->orderBy(Facility::select('name')->whereColumn('facilities.id', 'bookings.facility_id'), $dir),
            'asked' => 'created_at',
        ])->paginate(15)->withQueryString();

        foreach ($requests as $r) {
            $res = $r->event_id ? ServiceClient::get("events/{$r->event_id}") : null;
            $r->eventInfo = $res && ServiceClient::ok($res) ? $res : null;
            $r->clashList = $this->bookings->clashes($r->facility, $r->start_datetime, $r->end_datetime, $r->id);
            $r->closureList = $this->bookings->closures($r->facility, $r->start_datetime, $r->end_datetime);
        }

        return view('facilities.venue-requests', [
            'tab' => $tab, 'requests' => $requests, 'sort' => $sort,
            'pendingCount' => Booking::where('booking_type', 'club')->where('status', 'pending')->count(),
        ]);
    }

    public function decideVenue(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->booking_type === 'club', 404);
        $data = $request->validate(['decision' => ['required', 'in:approve,reject']]);
        $event = $booking->event;
        if ($data['decision'] === 'approve' && $event && ! in_array($event->status, ['pending', 'approved'], true)) {
            return back()->withErrors(['booking' => "The event was {$event->status}, so the venue is no longer needed."]);
        }
        if ($data['decision'] === 'approve' && $booking->start_datetime->isPast()) {
            return back()->withErrors(['booking' => 'This request is for a time that has passed.']);
        }
        try {
            $moved = DB::transaction(function () use ($booking, $data, $request) {
                if ($data['decision'] === 'reject') {
                    $booking->reject($request->user()->id);
                    // No venue means no event: the club hears why through the proposal and a notification.
                    if ($booking->event) {
                        app(EventService::class)->cancelEvent($booking->event, 'Facilities could not give this event the venue. Propose another venue or time.', 'rejected');
                    }

                    return 0;
                }
                if ($closure = $this->bookings->closures($booking->facility, $booking->start_datetime, $booking->end_datetime)->first()) {
                    throw new InvalidBookingTransition('The venue is closed for maintenance '.$closure->window().': '.$closure->reason.'.');
                }
                $clashes = $this->bookings->clashes($booking->facility, $booking->start_datetime, $booking->end_datetime, $booking->id);
                if ($clashes->contains(fn ($b) => $b->booking_type === 'club' && $b->status !== 'pending')) {
                    throw new InvalidBookingTransition('Another club event already holds this venue at that time.');
                }
                // Club events take priority: clashing student bookings are cancelled and never count as no-shows.
                $students = $clashes->where('booking_type', 'personal');
                $students->each(fn ($b) => $b->cancelByStaff());
                $booking->approve($request->user()->id);
                $title = $booking->event?->title ?? 'a club event';
                $students->each(fn ($b) => BookingService::tellBumped($b, "the venue was given to {$title}"));
                if ($booking->event) {
                    Notify::committee($booking->event->club, 'Venue confirmed',
                        "{$booking->facility->name} is confirmed for {$title} on {$booking->start_datetime->format('j M H:i')}.", 'proposals.index', [], 'good');
                }

                return $students->count();
            });
        } catch (InvalidBookingTransition $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return back()->with('status', $data['decision'] === 'approve'
            ? "Venue approved. {$moved} student ".\Illuminate\Support\Str::plural('booking', $moved).($moved === 1 ? ' was' : ' were').' cancelled to make room.'
            : 'Venue request rejected.');
    }

    public function scanner(Request $request): View
    {
        $this->bookings->sweepNoShows();
        $code = trim((string) $request->query('code'));
        $booking = null;
        if ($code !== '') {
            $booking = Booking::with('facility', 'student.user', 'loans.lines.equipment')
                ->where('qr_token', $code)
                ->orWhere(fn ($q) => preg_match('/^BK-\d{8}-(\d+)$/i', $code, $m) ? $q->whereKey((int) $m[1]) : $q->whereRaw('1 = 0'))
                ->first();
        }

        return view('facilities.scanner', [
            'code' => $code, 'booking' => $booking,
            'today' => Booking::with('facility', 'student.user')->where('booking_type', 'personal')->whereDate('start_datetime', today())
                ->whereIn('status', ['confirmed', 'checked_in', 'no_show'])->orderBy('start_datetime')->get(),
        ]);
    }

    public function checkIn(Booking $booking): RedirectResponse
    {
        try {
            $booking->checkIn();
        } catch (InvalidBookingTransition $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()->route('bookings.scanner')->with('status', $booking->student?->user->name.' checked in to '.$booking->facility->name.'.');
    }
}
