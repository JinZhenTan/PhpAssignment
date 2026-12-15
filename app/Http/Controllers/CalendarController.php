<?php

/*
 * Calendar: month, week and list views of everything dated that the user can see,
 * a facility filter, and an .ics export for phone or Outlook calendars.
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
use Illuminate\Http\Response;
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

    /** The user's next 60 days as an iCalendar file. */
    public function export(Request $request): Response
    {
        $entries = CalendarFeed::for($request->user())->between(today(), today()->addDays(60));
        $esc = fn (string $s) => str_replace(["\\", ';', ',', "\r", "\n"], ['\\\\', '\;', '\,', '', '\n'], $s);
        $utc = fn (Carbon $c) => $c->copy()->utc()->format('Ymd\THis\Z');
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//TAR UMT Penang//Campus Hub//EN', 'CALSCALE:GREGORIAN', 'X-WR-CALNAME:Campus Hub'];

        foreach ($entries as $i => $e) {
            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:'.md5($e['kind'].$e['start'].$e['title'].$i).'@campus-hub';
            $lines[] = 'DTSTAMP:'.$utc(now());
            if ($e['allDay']) {
                $lines[] = 'DTSTART;VALUE=DATE:'.$e['start']->format('Ymd');
                $lines[] = 'DTEND;VALUE=DATE:'.$e['start']->copy()->addDay()->format('Ymd');
            } else {
                $lines[] = 'DTSTART:'.$utc($e['start']);
                $lines[] = 'DTEND:'.$utc($e['end'] ?? $e['start']->copy()->addMinutes(30));
            }
            $lines[] = 'SUMMARY:'.$esc($e['title']);
            $lines[] = 'DESCRIPTION:'.$esc(CalendarFeed::KINDS[$e['kind']][0].'. '.$e['sub']);
            if ($e['href']) {
                $lines[] = 'URL:'.$e['href'];
            }
            $lines[] = 'END:VEVENT';
        }
        $lines[] = 'END:VCALENDAR';

        return response(implode("\r\n", $lines)."\r\n", 200, [
            'Content-Type'        => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="campus-hub.ics"',
        ]);
    }
}
