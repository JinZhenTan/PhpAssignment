<?php

/*
 * Reports (shared by all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 * Usage figures for a chosen period: facilities and no-shows, events and attendance, equipment loans,
 * fault fixing and clubs. Facilities staff see their own areas; Student Affairs sees all of it.
 * Every table downloads as CSV.
 */

namespace App\Http\Controllers;

use App\Models\Club;
use App\Models\Equipment;
use App\Models\Event;
use App\Models\Facility;
use App\Models\FaultReport;
use App\Support\CampusSettings;
use App\Support\Csv;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View|StreamedResponse
    {
        [$from, $to] = $this->period($request);
        $admin = $request->user()->role === 'admin';
        $sections = $admin ? ['facilities', 'events', 'equipment', 'faults', 'clubs'] : ['facilities', 'equipment', 'faults'];

        if ($request->filled('export')) {
            abort_unless(in_array($request->query('export'), $sections, true), 404);
            $rows = $this->{$request->query('export')}($from, $to);

            return Csv::download($request->query('export').'-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv', array_keys($rows->first() ?? ['No data' => '']), $rows->map(fn ($r) => array_values($r)));
        }

        $data = [];
        foreach ($sections as $s) {
            $data[$s] = $this->{$s}($from, $to);
        }

        return view('reports.index', ['data' => $data, 'from' => $from, 'to' => $to, 'admin' => $admin]);
    }

    /** ?from=YYYY-MM-DD&to=YYYY-MM-DD, default the last 30 days, at most a year. */
    private function period(Request $request): array
    {
        $parse = fn ($v, $default) => rescue(fn () => $v && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? Carbon::createFromFormat('Y-m-d', $v) : $default, $default, false);
        $to = $parse($request->query('to'), now())->endOfDay();
        $from = $parse($request->query('from'), now()->subDays(29))->startOfDay();
        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }
        if ($from->lt($to->copy()->subYear())) {
            $from = $to->copy()->subYear()->startOfDay();
        }

        return [$from, $to];
    }

    private function facilities(Carbon $from, Carbon $to): Collection
    {
        return Facility::withCount([
            'bookings as personal' => fn ($q) => $q->where('booking_type', 'personal')->whereBetween('start_datetime', [$from, $to]),
            'bookings as used' => fn ($q) => $q->where('booking_type', 'personal')->where('status', 'checked_in')->whereBetween('start_datetime', [$from, $to]),
            'bookings as no_show' => fn ($q) => $q->where('status', 'no_show')->whereBetween('start_datetime', [$from, $to]),
            'bookings as cancelled' => fn ($q) => $q->where('booking_type', 'personal')->where('status', 'cancelled')->whereBetween('start_datetime', [$from, $to]),
            'bookings as club_events' => fn ($q) => $q->where('booking_type', 'club')->whereIn('status', ['confirmed', 'checked_in'])->whereBetween('start_datetime', [$from, $to]),
        ])->orderBy('name')->get()->filter(fn ($f) => $f->personal || $f->club_events)
            ->map(fn ($f) => [
                'Facility' => $f->name, 'Venue' => $f->location.', '.CampusSettings::get("venues.{$f->location}.short", ''), 'Student bookings' => $f->personal, 'Checked in' => $f->used,
                'No-shows' => $f->no_show, 'Cancelled' => $f->cancelled, 'No-show rate %' => self::pct($f->no_show, $f->used + $f->no_show),
                'Club events' => $f->club_events,
            ])->sortByDesc('Student bookings')->values();
    }

    private function events(Carbon $from, Carbon $to): Collection
    {
        return Event::with('club')->whereIn('status', ['approved', 'completed'])->whereBetween('start_datetime', [$from, $to])
            ->withCount(['registrations as registered' => fn ($q) => $q->where('status', 'registered'), 'registrations as attended' => fn ($q) => $q->whereHas('attendance')])
            ->withSum(['registrations as merit' => fn ($q) => $q->join('attendances', 'attendances.registration_id', '=', 'registrations.id')->join('merit_records', 'merit_records.attendance_id', '=', 'attendances.id')], 'merit_records.points')
            ->orderBy('start_datetime')->get()
            ->map(fn ($e) => [
                'Event' => $e->title, 'Club' => $e->club->name, 'Date' => $e->start_datetime->format('Y-m-d'), 'Status' => ucfirst($e->status),
                'Quota' => $e->quota, 'Registered' => $e->registered, 'Attended' => $e->attended,
                'Attendance %' => $e->status === 'completed' ? self::pct($e->attended, $e->registered) : '', 'Merit given' => (int) $e->merit,
            ]);
    }

    private function equipment(Carbon $from, Carbon $to): Collection
    {
        return Equipment::with('loanLines.loan')->orderBy('name')->get()->map(function ($eq) use ($from, $to) {
            $lines = $eq->loanLines->filter(fn ($l) => $l->loan && $l->loan->requested_at && $l->loan->requested_at->between($from, $to));
            $collected = $lines->filter(fn ($l) => in_array($l->loan->status, ['collected', 'overdue', 'returned'], true));

            return [
                'Equipment' => $eq->name, 'Category' => CampusSettings::get("equipment_categories.{$eq->category}", $eq->category), 'Type' => $eq->is_tracked ? 'Tracked' : 'Consumable',
                'Requests' => $lines->pluck('loan_id')->unique()->count(), 'Units lent' => $collected->sum(fn ($l) => $l->quantity ?: 1),
                'Damaged' => $lines->where('return_condition', 'damaged')->count(), 'Lost' => $lines->where('return_condition', 'lost')->count(),
                'Out now' => $eq->loanLines->filter(fn ($l) => $l->loan && in_array($l->loan->status, ['collected', 'overdue'], true) && ! $l->return_condition)->count(),
            ];
        })->filter(fn ($r) => $r['Requests'] || $r['Out now'])->sortByDesc('Requests')->values();
    }

    private function faults(Carbon $from, Carbon $to): Collection
    {
        return FaultReport::with('facility')->whereBetween('created_at', [$from, $to])->get()->groupBy('facility_id')
            ->map(function ($group) {
                $fixed = $group->where('status', 'resolved')->filter(fn ($f) => $f->resolved_at);

                return [
                    'Facility' => $group->first()->facility->name, 'Reported' => $group->count(),
                    'High priority' => $group->where('priority', 'high')->count(), 'Fixed' => $fixed->count(),
                    'Still open' => $group->where('status', '!=', 'resolved')->count(),
                    'Average hours to fix' => $fixed->isEmpty() ? '' : round($fixed->avg(fn ($f) => $f->created_at->diffInMinutes($f->resolved_at)) / 60, 1),
                ];
            })->sortByDesc('Reported')->values();
    }

    private function clubs(Carbon $from, Carbon $to): Collection
    {
        return Club::with('advisor.user')->where('status', 'approved')
            ->withCount(['memberships as members' => fn ($q) => $q->where('status', 'approved'),
                'memberships as joined' => fn ($q) => $q->where('status', 'approved')->whereBetween('joined_at', [$from, $to]),
                'events as held' => fn ($q) => $q->where('status', 'completed')->whereBetween('start_datetime', [$from, $to]),
                'events as proposed' => fn ($q) => $q->whereBetween('created_at', [$from, $to])])
            ->orderBy('name')->get()
            ->map(fn ($c) => [
                'Club' => $c->name, 'Advisor' => $c->advisor?->user->name ?? '', 'Members' => $c->members,
                'New members' => $c->joined, 'Events proposed' => $c->proposed, 'Events held' => $c->held,
            ]);
    }

    private static function pct(int $part, int $whole): string
    {
        return $whole ? (string) round($part * 100 / $whole) : '';
    }
}
