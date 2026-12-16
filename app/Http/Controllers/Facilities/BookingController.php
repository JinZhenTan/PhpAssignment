<?php

/*
 * Modules 3 and 4: Facility Management, Facility Booking
 * Author: Tan Jin Zhen (Member B)
 * Student side: campus map, choose a slot, book, my bookings, booking pass, cancel.
 * Consumes Member A's checkUserRestriction (inside BookingService) and
 * Member D's getEquipmentAvailability on the booking page.
 */

namespace App\Http\Controllers\Facilities;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\SlotWatch;
use App\Patterns\State\InvalidBookingTransition;
use App\Services\BookingService;
use App\Support\CampusSettings;
use App\Support\Like;
use App\Support\ListSort;
use App\Support\ServiceClient;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    /** Equipment category lent for each facility type (Member D's categories). */
    /** How many taken slots one student can wait for at a time. */
    private const MAX_WATCHES = 5;

    private const EQUIPMENT_FOR = ['badminton_court' => 'badminton', 'ping_pong' => 'ping_pong', 'basketball_court' => 'basketball', 'netball_court' => 'netball'];

    public function __construct(private BookingService $bookings) {}

    public function map(Request $request): View
    {
        $all = Facility::with('parent')->where('status', '!=', 'inactive')->orderBy('name')->get();
        $types = $all->mapWithKeys(fn ($f) => [$f->type => $f->typeLabel()])->sort()->all();
        $type = array_key_exists((string) $request->query('type'), $types) ? $request->query('type') : null;
        $facilities = $all->when($type, fn ($c) => $c->where('type', $type))->groupBy('location');
        $venues = CampusSettings::get('venues');
        $selected = $request->query('venue', $facilities->keys()->first() ?? $all->first()?->location);

        return view('facilities.map', compact('facilities', 'venues', 'selected', 'types', 'type'));
    }

    public function slot(Request $request, Facility $facility): View
    {
        abort_if($facility->status === 'inactive', 404);
        $days = collect(range(0, $facility->advance_days))->map(fn ($i) => today()->addDays($i));
        $q = (string) $request->query('date', '');
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $q) && checkdate((int) substr($q, 5, 2), (int) substr($q, 8, 2), (int) substr($q, 0, 4))
            ? Carbon::parse($q)->startOfDay() : today();
        if ($date->lt(today()) || $date->gt(today()->addDays($facility->advance_days))) {
            $date = today();
        }

        // One row per hour between opening and closing, with who holds it.
        $taken = $this->bookings->clashes($facility, $date->copy(), $date->copy()->endOfDay());
        $closures = $this->bookings->closures($facility, $date->copy(), $date->copy()->endOfDay());
        $hours = [];
        for ($t = $date->copy()->setTimeFromTimeString($facility->open_time); $t->lt($date->copy()->setTimeFromTimeString($facility->close_time)); $t->addHour()) {
            $next = $t->copy()->addHour();
            $b = $taken->first(fn ($x) => $x->start_datetime->lt($next) && $x->end_datetime->gt($t));
            $closed = $closures->first(fn ($c) => $c->starts_at->lt($next) && $c->ends_at->gt($t));
            $hours[] = ['time' => $t->copy(), 'state' => $t->isPast() ? 'Past' : ($closed ? 'Maintenance'
                : ($b ? ($b->booking_type === 'club' ? 'Club event' : ($b->student_id === $request->user()->id ? 'Yours' : 'Booked')) : 'Free'))];
        }
        // Hours this student is already waiting on, so the grid shows "Waiting" instead of the button.
        $watching = SlotWatch::where('facility_id', $facility->id)->where('student_id', $request->user()->id)->whereNull('notified_at')
            ->whereDate('start_datetime', $date->toDateString())->get()->map(fn ($w) => $w->start_datetime->format('H:i'))->all();

        $checks = null;
        $start = $end = null;
        if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $request->query('start', ''))) {
            $start = $date->copy()->setTimeFromTimeString($request->query('start'));
            $end = $start->copy()->addHours(max(1, min((int) $request->query('hours', 1), $facility->max_hours_per_booking)));
            $checks = $this->bookings->checkPersonal($request->user(), $facility, $start, $end);
        }

        $equipment = null;
        if ($category = self::EQUIPMENT_FOR[$facility->type] ?? null) {
            $res = ServiceClient::get('equipment/availability', ['category' => $category]);
            $equipment = ServiceClient::ok($res) ? $res['items'] : false;
        }

        return view('facilities.slot', compact('facility', 'days', 'date', 'hours', 'checks', 'start', 'end', 'equipment', 'closures', 'watching'));
    }

    public function store(Request $request, Facility $facility): RedirectResponse
    {
        $data = $request->validate([
            'date'  => ['required', 'date_format:Y-m-d'],
            'start' => ['required', 'date_format:H:i'],
            'hours' => ['required', 'integer', 'min:1', 'max:'.$facility->max_hours_per_booking],
        ]);
        $start = Carbon::parse($data['date'].' '.$data['start']);
        $end = $start->copy()->addHours((int) $data['hours']);

        $failed = array_keys(array_filter($this->bookings->checkPersonal($request->user(), $facility, $start, $end), fn ($ok) => ! $ok));
        if ($failed) {
            return back()->withErrors(['booking' => 'Not booked. These rules are not met: '.implode('; ', $failed).'.']);
        }
        try {
            $booking = $this->bookings->createPersonal($request->user(), $facility, $start, $end);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()->route('bookings.pass', $booking)->with('status', 'Booked. Show this pass at the counter.');
    }

    public function mine(Request $request): View
    {
        $this->bookings->sweepNoShows();
        $tab = in_array($request->query('tab'), ['past', 'cancelled'], true) ? $request->query('tab') : 'upcoming';
        $me = $request->user();
        $base = Booking::with('facility')->where('student_id', $me->id)->where('booking_type', 'personal');

        $sort = ListSort::from($request, ['date' => ['When', 'date'], 'facility' => ['Facility', 'text'], 'status' => ['Status', 'text']],
            'date', $tab === 'upcoming' ? 'asc' : 'desc');
        $search = trim((string) $request->query('q', ''));
        $list = match ($tab) {
            'upcoming'  => (clone $base)->whereIn('status', ['confirmed', 'pending']),
            'past'      => (clone $base)->whereIn('status', ['checked_in', 'no_show']),
            'cancelled' => (clone $base)->whereIn('status', ['cancelled', 'rejected']),
        };
        $list->when($search !== '', fn ($q) => $q->whereHas('facility', fn ($f) => $f->where('name', 'like', Like::contains($search))));
        $sort->apply($list, [
            'date'     => 'start_datetime',
            'facility' => fn ($q, $dir) => $q->orderBy(Facility::select('name')->whereColumn('facilities.id', 'bookings.facility_id'), $dir),
            'status'   => 'status',
        ])->orderBy('start_datetime');
        $ban = ServiceClient::get("users/{$me->id}/restrictions", ['type' => 'booking_ban']);

        return view('facilities.my-bookings', [
            'tab' => $tab, 'bookings' => $list->paginate(15)->withQueryString(), 'sort' => $sort, 'search' => $search,
            'upcomingCount' => (clone $base)->whereIn('status', ['confirmed', 'pending'])->count(),
            'noShows' => (clone $base)->where('status', 'no_show')->where('start_datetime', '>=', now()->subDays(CampusSettings::rule('noshow_period_days')))->count(),
            'ban' => ServiceClient::ok($ban) ? $ban : null,
            'watches' => SlotWatch::with('facility')->where('student_id', $request->user()->id)->whereNull('notified_at')
                ->where('start_datetime', '>', now())->orderBy('start_datetime')->get(),
        ]);
    }

    public function pass(Request $request, Booking $booking): View
    {
        abort_unless($booking->student_id === $request->user()->id, 404);
        $writer = new Writer(new ImageRenderer(new RendererStyle(220, 1), new SvgImageBackEnd()));
        $window = CampusSettings::rule('checkin_window_minutes');

        return view('facilities.pass', [
            'booking' => $booking->load('facility', 'student.user', 'loans.lines.equipment'),
            'qr' => $booking->qr_token && $booking->status === 'confirmed' ? $writer->writeString($booking->qr_token) : null,
            'opens' => $booking->start_datetime->copy()->subMinutes($window),
            'closes' => $booking->start_datetime->copy()->addMinutes($window),
        ]);
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->student_id === $request->user()->id && $booking->booking_type === 'personal', 404);
        try {
            $booking->cancel();
        } catch (InvalidBookingTransition $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }
        // Anyone waiting for this time hears it is free again.
        $this->bookings->tellWatchers($booking);

        return redirect()->route('bookings.mine')->with('status', 'Booking cancelled. The slot is free for others.');
    }

    /** "Tell me if it frees up" on a slot someone else holds. */
    public function watch(Request $request, Facility $facility): RedirectResponse
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d'], 'start' => ['required', 'date_format:H:i']]);
        $start = Carbon::parse($data['date'].' '.$data['start']);
        $end = $start->copy()->addHour();
        if ($start->isPast() || ! in_array($facility->bookable_by, ['student', 'both'], true)) {
            return back()->withErrors(['booking' => 'You can only wait for a future slot that students can book.']);
        }
        if ($this->bookings->clashes($facility, $start, $end)->isEmpty()) {
            return back()->withErrors(['booking' => 'That slot is free now. Pick it and book it.']);
        }
        $open = SlotWatch::where('student_id', $request->user()->id)->whereNull('notified_at')->where('start_datetime', '>', now())->count();
        if ($open >= self::MAX_WATCHES) {
            return back()->withErrors(['booking' => 'You are already waiting for '.self::MAX_WATCHES.' slots. Remove one on My bookings first.']);
        }
        SlotWatch::updateOrCreate(
            ['facility_id' => $facility->id, 'student_id' => $request->user()->id, 'start_datetime' => $start],
            ['end_datetime' => $end, 'notified_at' => null],
        );

        return back()->with('status', 'We will tell you if '.$facility->name.' at '.$start->format('D j M, H:i').' frees up.');
    }

    public function unwatch(Request $request, SlotWatch $watch): RedirectResponse
    {
        abort_unless($watch->student_id === $request->user()->id, 404);
        $watch->delete();

        return back()->with('status', 'You are no longer waiting for that slot.');
    }
}
