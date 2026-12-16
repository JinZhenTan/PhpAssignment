<?php

/*
 * Calendar: month, week and list views of everything dated that the user can see,
 * and a facility filter.
 * Author: Tan Jin Zhen (Member B).
 */

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Services\BookingService;
use App\Services\EventService;
use App\Services\LoanService;
use App\Support\CalendarFeed;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(Request $request, BookingService $bookings, EventService $events, LoanService $loans): View
    {
        $data = $request->validate([
            'view'     => ['nullable', 'in:month,week,list'],
            'date'     => ['nullable', 'date_format:Y-m-d'],
            'show'     => ['nullable', 'array'],
            'show.*'   => ['string', 'in:'.implode(',', array_keys(CalendarFeed::KINDS))],
            'facility' => ['nullable', 'integer', 'exists:facilities,id'],
        ]);
        $bookings->sweepNoShows();
        $events->completeFinished();
        $loans->sweepOverdue();

        $user = $request->user();
        $feed = CalendarFeed::for($user);
        $view = $data['view'] ?? 'month';
        $date = isset($data['date']) ? Carbon::parse($data['date']) : today();
        $show = $data['show'] ?? [];
        // Query strings arrive as text; cast so the drop-down can match the facility's integer id.
        $facilityId = in_array('booking', $feed->kinds(), true) && isset($data['facility']) ? (int) $data['facility'] : null;

        [$from, $to] = match ($view) {
            'week'  => [$date->copy()->startOfWeek(), $date->copy()->endOfWeek()],
            'list'  => [$date->copy(), $date->copy()->addDays(30)],
            default => [$date->copy()->startOfMonth()->startOfWeek(), $date->copy()->endOfMonth()->endOfWeek()],
        };
        $entries = $feed->between($from, $to, $show, $facilityId);
        $byDay = $entries->groupBy(fn ($e) => $e['start']->toDateString());

        [$prev, $next] = match ($view) {
            'week'  => [$date->copy()->subWeek(), $date->copy()->addWeek()],
            'list'  => [$date->copy()->subDays(31), $date->copy()->addDays(31)],
            default => [$date->copy()->subMonthNoOverflow()->startOfMonth(), $date->copy()->addMonthNoOverflow()->startOfMonth()],
        };

        return view('calendar.index', [
            'view'       => $view,
            'date'       => $date,
            'from'       => $from,
            'to'         => $to,
            'kinds'      => $feed->kinds(),
            'show'       => $show,
            'entries'    => $entries,
            'byDay'      => $byDay,
            'dayEntries' => $byDay->get($date->toDateString(), collect()),
            'prev'       => $prev,
            'next'       => $next,
            'facilityId' => $facilityId,
            'facilities' => $facilityId !== null || in_array('booking', $feed->kinds(), true)
                ? Facility::where('status', '!=', 'inactive')->orderBy('location')->orderBy('name')->get(['id', 'name', 'location'])
                : collect(),
        ]);
    }
}
