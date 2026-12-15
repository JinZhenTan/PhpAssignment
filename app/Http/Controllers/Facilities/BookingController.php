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
use App\Patterns\State\InvalidBookingTransition;
use App\Services\BookingService;
use App\Support\CampusSettings;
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
    private const EQUIPMENT_FOR = ['badminton_court' => 'badminton', 'ping_pong' => 'ping_pong', 'basketball_court' => 'basketball', 'netball_court' => 'netball'];

    public function __construct(private BookingService $bookings) {}

    public function map(Request $request): View
    {
        $facilities = Facility::with('parent')->where('status', '!=', 'inactive')->orderBy('name')->get()->groupBy('location');
        $venues = CampusSettings::get('venues');
        $selected = $request->query('venue', $facilities->keys()->first());

        return view('facilities.map', compact('facilities', 'venues', 'selected'));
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
        $hours = [];
        for ($t = $date->copy()->setTimeFromTimeString($facility->open_time); $t->lt($date->copy()->setTimeFromTimeString($facility->close_time)); $t->addHour()) {
            $b = $taken->first(fn ($x) => $x->start_datetime->lt($t->copy()->addHour()) && $x->end_datetime->gt($t));
            $hours[] = ['time' => $t->copy(), 'state' => $b ? ($b->booking_type === 'club' ? 'Club event' : ($b->student_id === $request->user()->id ? 'Yours' : 'Booked')) : ($t->isPast() ? 'Past' : 'Free')];
        }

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

        return view('facilities.slot', compact('facility', 'days', 'date', 'hours', 'checks', 'start', 'end', 'equipment'));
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

        $list = match ($tab) {
            'upcoming'  => (clone $base)->whereIn('status', ['confirmed', 'pending'])->orderBy('start_datetime'),
            'past'      => (clone $base)->whereIn('status', ['checked_in', 'no_show'])->latest('start_datetime'),
            'cancelled' => (clone $base)->whereIn('status', ['cancelled', 'rejected'])->latest('start_datetime'),
        };
        $ban = ServiceClient::get("users/{$me->id}/restrictions", ['type' => 'booking_ban']);

        return view('facilities.my-bookings', [
            'tab' => $tab, 'bookings' => $list->paginate(15)->withQueryString(),
            'upcomingCount' => (clone $base)->whereIn('status', ['confirmed', 'pending'])->count(),
            'noShows' => (clone $base)->where('status', 'no_show')->where('start_datetime', '>=', now()->subDays(CampusSettings::rule('noshow_period_days')))->count(),
            'ban' => ServiceClient::ok($ban) ? $ban : null,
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

        return redirect()->route('bookings.mine')->with('status', 'Booking cancelled. The slot is free for others.');
    }
}
