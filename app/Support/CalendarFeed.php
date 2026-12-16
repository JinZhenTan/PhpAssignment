<?php

/*
 * Calendar feed: gathers everything with a date that the signed-in user may see
 * (bookings, events, tickets, club proposals, loans due back, ban end dates, faults)
 * into one list of calendar entries, so every role gets one schedule view.
 * Author: Tan Jin Zhen (Member B), reading each member's tables in their own terms.
 */

namespace App\Support;

use App\Models\Booking;
use App\Models\Club;
use App\Models\EquipmentLoan;
use App\Models\Event;
use App\Models\FaultReport;
use App\Models\Registration;
use App\Models\Restriction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class CalendarFeed
{
    /** Kind key => [legend label, colour]. */
    public const KINDS = [
        'booking' => ['Facility bookings', '#1D4ED8'],
        'ticket'  => ['My events', '#6D28D9'],
        'event'   => ['Campus events', '#15803D'],
        'club'    => ['Club proposals', '#B45309'],
        'loan'    => ['Equipment due back', '#B91C1C'],
        'ban'     => ['Bans ending', '#7F1D1D'],
        'fault'   => ['Fault reports', '#475569'],
    ];

    public function __construct(private User $user) {}

    public static function for(User $user): self
    {
        return new self($user);
    }

    /** The kinds this user's role can see, in legend order. */
    public function kinds(): array
    {
        $u = $this->user;
        $staffSide = $u->isFacilityStaff();
        $kinds = ['booking', 'event'];
        if ($u->role === 'student') {
            $kinds = ['booking', 'ticket', 'event', 'loan', 'ban'];
            if ($u->isCommittee()) {
                $kinds[] = 'club';
            }
        } else {
            if ($u->role === 'admin' || $u->isAdvisor()) {
                $kinds[] = 'club';
            }
            if ($staffSide) {
                $kinds[] = 'loan';
                $kinds[] = 'fault';
            }
            if ($u->role === 'admin') {
                $kinds[] = 'ban';
            }
            if (! $staffSide) {
                $kinds = array_values(array_diff($kinds, ['booking']));
            }
        }

        return array_values(array_intersect(array_keys(self::KINDS), $kinds));
    }

    /**
     * Entries between two dates (inclusive), sorted by start time.
     *
     * @param  array  $only  kinds to include (empty means all the user can see)
     * @param  int|null  $facilityId  limit bookings to one facility (students see others' bookings as "Booked")
     */
    public function between(Carbon $from, Carbon $to, array $only = [], ?int $facilityId = null): Collection
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();
        $kinds = $only ? array_intersect($this->kinds(), $only) : $this->kinds();
        $out = collect();

        foreach ($kinds as $kind) {
            $out = $out->concat(match ($kind) {
                'booking' => $this->bookings($from, $to, $facilityId),
                'ticket'  => $this->tickets($from, $to),
                'event'   => $this->events($from, $to),
                'club'    => $this->clubProposals($from, $to),
                'loan'    => $this->loans($from, $to),
                'ban'     => $this->bans($from, $to),
                'fault'   => $this->faults($from, $to),
            });
        }

        return $out->sortBy(fn ($e) => [$e['allDay'] ? 0 : 1, $e['start']->timestamp])->values();
    }

    private function entry(string $kind, Carbon $start, ?Carbon $end, string $title, string $sub, ?string $href, ?string $status = null, bool $allDay = false): array
    {
        return compact('kind', 'start', 'end', 'title', 'sub', 'href', 'status', 'allDay') + ['color' => self::KINDS[$kind][1]];
    }

    private function inRange($q, string $col, Carbon $from, Carbon $to)
    {
        return $q->whereBetween($col, [$from, $to]);
    }

    private function bookings(Carbon $from, Carbon $to, ?int $facilityId): Collection
    {
        $u = $this->user;
        $staff = $u->isFacilityStaff();
        $q = Booking::with('facility', 'student.user', 'event')
            ->whereIn('status', ['pending', 'confirmed', 'checked_in', 'no_show']);
        $this->inRange($q, 'start_datetime', $from, $to);

        if ($facilityId) {
            $q->where('facility_id', $facilityId);
        } elseif (! $staff) {
            $q->where('student_id', $u->id)->where('booking_type', 'personal');
        }

        return $q->orderBy('start_datetime')->get()->map(function (Booking $b) use ($u, $staff) {
            $mine = $b->student_id === $u->id && $b->booking_type === 'personal';
            $where = $b->facility->name.', venue '.$b->facility->location;
            if ($b->booking_type === 'club') {
                $title = 'Club event: '.($b->event?->title ?? 'venue booking');
                $href = $staff && $b->status === 'pending' ? route('venue-requests.index') : null;
            } elseif ($mine || $staff) {
                $title = $b->facility->name.($staff && ! $mine ? ' ('.($b->student?->user->name ?? 'student').')' : '');
                $href = $mine ? route('bookings.pass', $b) : null;
            } else {
                $title = 'Booked';
                $href = null;
            }

            return $this->entry('booking', $b->start_datetime, $b->end_datetime, $title, $b->timeRange().', '.$where, $href, $mine || $staff ? $b->status : null);
        });
    }

    private function tickets(Carbon $from, Carbon $to): Collection
    {
        return Registration::with('event.venueBooking.facility')
            ->where('student_id', $this->user->id)->whereIn('status', ['registered', 'waitlisted'])
            ->whereHas('event', fn ($q) => $this->inRange($q->whereIn('status', ['approved', 'completed']), 'start_datetime', $from, $to))
            ->get()->map(fn (Registration $r) => $this->entry('ticket', $r->event->start_datetime, $r->event->end_datetime,
                $r->event->title,
                $r->event->start_datetime->format('H:i').' to '.$r->event->end_datetime->format('H:i').$this->venue($r->event),
                route('events.ticket', $r), $r->status));
    }

    private function events(Carbon $from, Carbon $to): Collection
    {
        $u = $this->user;
        $q = Event::with('club', 'venueBooking.facility')->whereIn('status', ['approved', 'completed']);
        $this->inRange($q, 'start_datetime', $from, $to);
        if ($u->role === 'student') {
            $q->whereDoesntHave('registrations', fn ($r) => $r->where('student_id', $u->id)->whereIn('status', ['registered', 'waitlisted']));
        }
        $canReview = $u->role === 'admin' || $u->isAdvisor();

        return $q->get()->map(fn (Event $e) => $this->entry('event', $e->start_datetime, $e->end_datetime,
            $e->title,
            $e->club->name.', '.$e->start_datetime->format('H:i').' to '.$e->end_datetime->format('H:i').$this->venue($e),
            $u->role === 'student' ? route('events.show', $e) : ($canReview ? route('proposals.review', $e) : null),
            $e->status === 'completed' ? 'completed' : null));
    }

    /** Proposals still being worked on: the committee's own club, the advisor's clubs, or all for Student Affairs. */
    private function clubProposals(Carbon $from, Carbon $to): Collection
    {
        $u = $this->user;
        $q = Event::with('club', 'venueBooking.facility');
        $this->inRange($q, 'start_datetime', $from, $to);

        if ($u->role === 'student') {
            $q->where('club_id', $u->committeeMembership()->club_id)->whereIn('status', ['draft', 'pending', 'rejected', 'cancelled']);
            $href = fn (Event $e) => route('proposals.index');
        } else {
            $q->where('status', 'pending');
            if ($u->role !== 'admin') {
                $q->whereIn('club_id', Club::where('advisor_id', $u->id)->pluck('id'));
            }
            $href = fn (Event $e) => route('proposals.review', $e);
        }

        return $q->get()->map(fn (Event $e) => $this->entry('club', $e->start_datetime, $e->end_datetime,
            $e->title, $e->club->name.', '.$e->start_datetime->format('H:i').' to '.$e->end_datetime->format('H:i'), $href($e), $e->status));
    }

    private function loans(Carbon $from, Carbon $to): Collection
    {
        $u = $this->user;
        $q = EquipmentLoan::with('lines.equipment', 'student.user')->whereIn('status', ['requested', 'collected', 'overdue']);
        $this->inRange($q, 'due_at', $from, $to);
        if ($u->role === 'student') {
            $q->where('student_id', $u->id);
        }

        return $q->get()->map(function (EquipmentLoan $l) use ($u) {
            $items = $l->lines->map(fn ($line) => $line->quantity > 1 ? $line->quantity.' x '.$line->equipment->name : $line->equipment->name)->implode(', ');
            $who = $u->role === 'student' ? '' : ' ('.($l->student?->user->name ?? 'student').')';

            return $this->entry('loan', $l->due_at, null, 'Return: '.$items.$who,
                'Due at '.$l->due_at->format('H:i').' at the equipment counter',
                $u->role === 'student' ? route('loans.mine') : route('loans.counter'), $l->status);
        });
    }

    private function bans(Carbon $from, Carbon $to): Collection
    {
        $u = $this->user;
        $q = Restriction::with('user')->current()->whereNotNull('end_date')->whereBetween('end_date', [$from->toDateString(), $to->toDateString()]);
        if ($u->role === 'student') {
            $q->where('user_id', $u->id);
        }

        return $q->get()->map(fn (Restriction $r) => $this->entry('ban', $r->end_date->copy()->startOfDay(), null,
            ($r->type === 'booking_ban' ? 'Booking ban ends' : 'Borrowing ban ends').($u->role === 'student' ? '' : ': '.$r->user->name),
            'Last day of the ban. '.$r->reason, $u->role === 'admin' ? route('restrictions.index') : null, null, true));
    }

    private function faults(Carbon $from, Carbon $to): Collection
    {
        $q = FaultReport::with('facility')->where('status', '!=', 'resolved');
        $this->inRange($q, 'created_at', $from, $to);

        return $q->get()->map(fn (FaultReport $f) => $this->entry('fault', $f->created_at, null,
            'Fault: '.$f->facility->name, ucfirst($f->priority).' priority. '.\Illuminate\Support\Str::limit($f->description, 80),
            route('faults.index'), $f->status));
    }

    private function venue(Event $e): string
    {
        $f = $e->venueBooking?->facility;

        return $f ? ', '.$f->name.', venue '.$f->location : '';
    }
}
