<?php

/*
 * Module 5: Event Proposal and Approval
 * Author: Tang Jun Ping (Member C)
 * Committee: draft, edit and submit proposals (submitting requests the venue),
 * and scan tickets at the door. Advisor and admin: approve or reject.
 */

namespace App\Http\Controllers\Events;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Facility;
use App\Models\Registration;
use App\Services\EventService;
use App\Support\CampusSettings;
use App\Support\Csv;
use App\Support\Notify;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use App\Support\ListSort;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Support\Images;

class ProposalController extends Controller
{
    public function __construct(private EventService $events) {}

    private function club(Request $request)
    {
        return ($request->user()->committeeMembership() ?? abort(403))->club;
    }

    private function ownEvent(Request $request, Event $event): void
    {
        abort_unless($event->club_id === $this->club($request)->id, 404);
    }

    public function index(Request $request): View
    {
        $this->events->completeFinished();
        $club = $this->club($request);

        $sort = ListSort::from($request, ['stage' => ['Event approval', 'text'], 'date' => ['Date', 'date'], 'title' => ['Event', 'text']], 'stage');
        $status = in_array($request->query('status'), ['draft', 'pending', 'approved', 'rejected', 'completed', 'cancelled'], true) ? $request->query('status') : null;
        $events = Event::with('venueBooking.facility')->withCount(['registrations as attended' => fn ($q) => $q->whereHas('attendance')])
            ->where('club_id', $club->id)->when($status, fn ($q) => $q->where('status', $status));
        $sort->apply($events, [
            'stage' => fn ($q, $dir) => $q->orderByRaw("FIELD(status, 'draft', 'pending', 'approved', 'rejected', 'completed', 'cancelled') {$dir}"),
            'date'  => 'start_datetime',
            'title' => 'title',
        ])->latest('start_datetime');

        return view('events.proposals', [
            'club' => $club,
            'sort' => $sort,
            'status' => $status,
            'events' => $events->get(),
            'canPropose' => $this->events->canPropose($request->user(), $club->id),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new Event(['merit_points' => CampusSettings::rule('default_merit'), 'quota' => 30, 'category' => 'sports']));
    }

    public function edit(Request $request, Event $event): View
    {
        $this->ownEvent($request, $event);
        abort_unless($event->status === 'draft', 409, 'Only drafts can be edited.');

        return $this->form($request, $event);
    }

    private function form(Request $request, Event $event): View
    {
        $club = $this->club($request);
        abort_unless($this->events->canPropose($request->user(), $club->id), 403, 'Only the president or secretary proposes events.');
        $venues = Facility::whereIn('bookable_by', ['club', 'both'])->where('status', 'available')->orderBy('location')->orderBy('name')->get();

        $availability = null;
        if ($request->filled(['check_facility', 'date', 'start_time', 'end_time'])) {
            $availability = $this->events->venueAvailability((int) $request->check_facility, $request->date.' '.$request->start_time.':00', $request->date.' '.$request->end_time.':00');
        }

        return view('events.proposal-form', compact('club', 'event', 'venues', 'availability'));
    }

    private function validated(Request $request): array
    {
        $d = $request->validate([
            'title'        => ['required', 'string', 'max:150'],
            'description'  => ['required', 'string', 'max:2000'],
            'category'     => ['required', 'in:sports,academic,cultural,community'],
            'date'         => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time'   => ['required', 'date_format:H:i'],
            'end_time'     => ['required', 'date_format:H:i', 'after:start_time'],
            'quota'        => ['required', 'integer', 'between:1,2000'],
            'budget'       => ['nullable', 'numeric', 'between:0,100000'],
            'merit_points' => ['required', 'integer', 'between:0,10'],
            'facility_id'  => ['required', 'exists:facilities,id'],
            'action'       => ['required', 'in:draft,submit'],
        ]);
        // The quota cannot be more people than the venue holds.
        $venue = Facility::find($d['facility_id']);
        if ($d['quota'] > $venue->capacity) {
            throw \Illuminate\Validation\ValidationException::withMessages(['quota' => "{$venue->name} holds {$venue->capacity} people. Lower the quota or choose a bigger venue."]);
        }
        $d['start_datetime'] = Carbon::parse($d['date'].' '.$d['start_time']);
        $d['end_datetime'] = Carbon::parse($d['date'].' '.$d['end_time']);
        if ($d['start_datetime']->isPast()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['start_time' => 'That start time has already passed today. Choose a later time or another day.']);
        }
        $d['budget'] = $d['budget'] ?? 0;

        return $d;
    }

    public function store(Request $request): RedirectResponse
    {
        $club = $this->club($request);
        abort_unless($this->events->canPropose($request->user(), $club->id), 403);
        $d = $this->validated($request);
        $request->validate(['image' => Images::rule()]);
        $event = Event::create(collect($d)->only(['title', 'description', 'category', 'start_datetime', 'end_datetime', 'quota', 'budget', 'merit_points'])->all() + ['club_id' => $club->id, 'status' => 'draft']);

        return $this->afterSave($request, $event, $d);
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $this->ownEvent($request, $event);
        abort_unless($event->status === 'draft' && $this->events->canPropose($request->user(), $event->club_id), 403);
        $d = $this->validated($request);
        $request->validate(['image' => Images::rule()]);
        $event->update(collect($d)->only(['title', 'description', 'category', 'start_datetime', 'end_datetime', 'quota', 'budget', 'merit_points'])->all());

        return $this->afterSave($request, $event, $d);
    }

    private function afterSave(Request $request, Event $event, array $d): RedirectResponse
    {
        Images::apply($request, $event, 'events');
        if ($d['action'] === 'draft') {
            return redirect()->route('proposals.edit', [$event, 'check_facility' => $d['facility_id']])->with('status', 'Draft saved.');
        }
        try {
            $this->events->submit($event, (int) $d['facility_id'], $request->user());
        } catch (\RuntimeException $e) {
            return redirect()->route('proposals.edit', $event)->withErrors(['facility_id' => $e->getMessage()]);
        }

        return redirect()->route('proposals.index')->with('status', 'Submitted. The advisor reviews the event and Facilities reviews the venue.');
    }

    /** Who registered, who is waiting and who came. ?format=csv downloads the same list. */
    public function attendees(Request $request, Event $event): View|StreamedResponse
    {
        $this->ownEvent($request, $event);
        $sort = ListSort::from($request, ['name' => ['Name', 'text'], 'status' => ['Status', 'text'], 'registered' => ['Registered', 'date'], 'checked' => ['Checked in', 'date']], 'status');
        $show = in_array($request->query('show'), ['registered', 'waitlisted', 'cancelled', 'attended', 'absent'], true) ? $request->query('show') : null;
        $search = trim((string) $request->query('q', ''));
        $list = Registration::with(['student.user', 'attendance'])->where('event_id', $event->id)
            ->orderByRaw("FIELD(status, 'registered', 'waitlisted', 'cancelled')")->orderBy('registered_at')->get();
        $all = $list;
        $list = $sort->collection($list
            ->when($show === 'attended', fn ($c) => $c->filter(fn ($r) => $r->attendance))
            ->when($show === 'absent', fn ($c) => $c->filter(fn ($r) => $r->status === 'registered' && ! $r->attendance))
            ->when(in_array($show, ['registered', 'waitlisted', 'cancelled'], true), fn ($c) => $c->where('status', $show))
            ->when($search !== '', fn ($c) => $c->filter(fn ($r) => str_contains(mb_strtolower($r->student->user->name.' '.$r->student->student_no), mb_strtolower($search)))), [
                'name'       => fn ($r) => $r->student->user->name,
                'status'     => fn ($r) => array_search($r->status, ['registered', 'waitlisted', 'cancelled'], true).$r->registered_at?->format('YmdHis'),
                'registered' => fn ($r) => $r->registered_at?->timestamp ?? 0,
                'checked'    => fn ($r) => $r->attendance?->check_in_time?->timestamp ?? 0,
            ]);
        if ($request->query('format') === 'csv') {
            return Csv::download(Str::slug($event->title).'-attendees.csv',
                ['Name', 'Student ID', 'Programme', 'Status', 'Registered at', 'Checked in at'],
                $list->map(fn ($r) => [$r->student->user->name, $r->student->student_no, $r->student->programme, $r->status,
                    $r->registered_at?->format('Y-m-d H:i'), $r->attendance?->check_in_time?->format('Y-m-d H:i')]));
        }

        return view('events.attendees', ['event' => $event->load('venueBooking.facility'), 'list' => $list, 'all' => $all, 'sort' => $sort, 'show' => $show, 'search' => $search]);
    }

    /** The president or secretary calls off their own event; everyone with a place is told. */
    public function cancel(Request $request, Event $event): RedirectResponse
    {
        $this->ownEvent($request, $event);
        abort_unless($this->events->canPropose($request->user(), $event->club_id), 403, 'Only the president or secretary cancels events.');
        $data = $request->validate(['reason' => ['required', 'string', 'max:200']]);
        if (! in_array($event->status, ['pending', 'approved'], true) || $event->start_datetime->isPast()) {
            return back()->withErrors(['event' => 'Only a pending or approved event that has not started can be cancelled.']);
        }
        $outcomes = $this->events->cancelEvent($event, 'Cancelled by '.$event->club->name.': '.$data['reason'], 'cancelled', false);

        return back()->with('status', $event->title.' is cancelled and its venue is released. '.implode(' ', $outcomes));
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        $this->ownEvent($request, $event);
        abort_unless($event->status === 'draft', 409);
        $event->delete();

        return redirect()->route('proposals.index')->with('status', 'Draft deleted.');
    }

    /* Advisor and Student Affairs review */

    public function reviewList(Request $request): View
    {
        $this->events->completeFinished();
        $user = $request->user();
        $events = Event::with('club.advisor.user', 'venueBooking.facility')->where('status', 'pending')
            ->when($user->role !== 'admin', fn ($q) => $q->whereHas('club', fn ($c) => $c->where('advisor_id', $user->id)))
            ->get();
        $sort = ListSort::from($request, ['waiting' => ['Waiting', 'number'], 'date' => ['Date', 'date'], 'club' => ['Club', 'text'], 'title' => ['Event', 'text']], 'waiting', 'desc');
        $events = $sort->collection($events, [
            'waiting' => fn ($e) => now()->timestamp - $e->updated_at->timestamp,
            'date'    => fn ($e) => $e->start_datetime->timestamp,
            'club'    => fn ($e) => $e->club->name,
            'title'   => fn ($e) => $e->title,
        ]);

        return view('events.review-list', ['events' => $events, 'admin' => $user->role === 'admin', 'sort' => $sort]);
    }

    public function review(Request $request, Event $event): View
    {
        $this->mayReview($request, $event);

        return view('events.review', [
            'event' => $event->load('club.advisor.user'),
            'venue' => $this->events->venueBooking($event),
            'history' => Event::where('club_id', $event->club_id)->where('status', 'completed')->whereYear('start_datetime', now()->year)->count(),
        ]);
    }

    public function decide(Request $request, Event $event): RedirectResponse
    {
        $this->mayReview($request, $event);
        abort_unless($event->status === 'pending', 409, 'This proposal was already decided.');
        if ($event->start_datetime->isPast()) {
            return back()->withErrors(['decision' => 'The event date has passed, so it can no longer be approved.']);
        }
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'comment'  => ['nullable', 'required_if:decision,reject', 'string', 'max:255'],
        ], ['comment.required_if' => 'Tell the club why it is rejected.']);

        $venue = $event->venueBooking;
        if ($data['decision'] === 'approve' && $venue && in_array($venue->status, ['rejected', 'cancelled'], true)) {
            return back()->withErrors(['decision' => 'Facilities did not give this event a venue, so it cannot be approved.']);
        }
        if ($data['decision'] === 'approve') {
            $event->update(['status' => 'approved', 'approved_by' => $request->user()->id, 'rejection_reason' => null]);
            Notify::committee($event->club, 'Proposal approved',
                "{$event->title} is approved.".($venue?->status === 'confirmed' ? ' Students can register now.' : ' Students can register once Facilities confirms the venue.'), 'proposals.index', [], 'good');
        } else {
            // A rejected event no longer needs its venue: cancelEvent frees the slot and tells the committee.
            $event->update(['approved_by' => $request->user()->id]);
            $this->events->cancelEvent($event, $data['comment'], 'rejected');
        }
        Log::info('Event proposal decided', ['event' => $event->id, 'decision' => $data['decision'], 'by' => $request->user()->id]);

        return redirect()->route($request->user()->role === 'admin' ? 'admin.events.index' : 'advisor.proposals')
            ->with('status', $event->title.($data['decision'] === 'approve' ? ' approved. Students can register once the venue is approved too.' : ' rejected.'));
    }

    private function mayReview(Request $request, Event $event): void
    {
        $user = $request->user();
        abort_unless($user->role === 'admin' || $event->club->advisor_id === $user->id, 403);
    }

    /* Door scanner for the organising committee */

    public function scanner(Request $request): View
    {
        $club = $this->club($request);
        $events = Event::where('club_id', $club->id)->where('status', 'approved')
            ->where('end_datetime', '>', now())->where('start_datetime', '<', now()->addDay())->orderBy('start_datetime')->get();
        $event = $events->firstWhere('id', $request->integer('event')) ?? $events->first();
        $code = trim((string) $request->query('code'));
        $reg = null;
        if ($event && $code !== '') {
            $reg = Registration::with('student.user', 'attendance')->where('event_id', $event->id)
                ->where(fn ($q) => $q->where('qr_token', $code)->orWhere('id', preg_match('/^EV-\d+-(\d+)$/i', $code, $m) ? (int) $m[1] : 0))->first();
        }

        return view('events.scanner', [
            'club' => $club, 'events' => $events, 'event' => $event, 'code' => $code, 'reg' => $reg,
            'scanned' => $event ? Registration::where('event_id', $event->id)->whereHas('attendance')->count() : 0,
            'registered' => $event ? Registration::where('event_id', $event->id)->where('status', 'registered')->count() : 0,
        ]);
    }

    public function markAttended(Request $request, Registration $registration): RedirectResponse
    {
        abort_unless($registration->event->club_id === $this->club($request)->id, 404);
        try {
            $outcomes = $this->events->recordAttendance($registration->load('event', 'attendance'), $request->user());
        } catch (\RuntimeException $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
        }

        return redirect()->route('attendance.scanner', ['event' => $registration->event_id])
            ->with('status', $registration->student->user->name.' marked attended. '.implode(' ', $outcomes));
    }
}
