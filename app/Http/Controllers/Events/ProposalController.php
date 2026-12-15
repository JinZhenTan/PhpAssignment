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
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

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

        return view('events.proposals', [
            'club' => $club,
            'events' => Event::with('venueBooking.facility')->withCount(['registrations as attended' => fn ($q) => $q->whereHas('attendance')])
                ->where('club_id', $club->id)->orderByRaw("FIELD(status, 'draft', 'pending', 'approved', 'rejected', 'completed', 'cancelled')")->latest('start_datetime')->get(),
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
        $d['budget'] = $d['budget'] ?? 0;

        return $d;
    }

    public function store(Request $request): RedirectResponse
    {
        $club = $this->club($request);
        abort_unless($this->events->canPropose($request->user(), $club->id), 403);
        $d = $this->validated($request);
        $event = Event::create(collect($d)->only(['title', 'description', 'category', 'start_datetime', 'end_datetime', 'quota', 'budget', 'merit_points'])->all() + ['club_id' => $club->id, 'status' => 'draft']);

        return $this->afterSave($request, $event, $d);
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $this->ownEvent($request, $event);
        abort_unless($event->status === 'draft' && $this->events->canPropose($request->user(), $event->club_id), 403);
        $d = $this->validated($request);
        $event->update(collect($d)->only(['title', 'description', 'category', 'start_datetime', 'end_datetime', 'quota', 'budget', 'merit_points'])->all());

        return $this->afterSave($request, $event, $d);
    }

    private function afterSave(Request $request, Event $event, array $d): RedirectResponse
    {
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
            ->oldest('updated_at')->get();

        return view('events.review-list', ['events' => $events, 'admin' => $user->role === 'admin']);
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
        $event->update($data['decision'] === 'approve'
            ? ['status' => 'approved', 'approved_by' => $request->user()->id, 'rejection_reason' => null]
            : ['status' => 'rejected', 'approved_by' => $request->user()->id, 'rejection_reason' => $data['comment']]);
        // A rejected event no longer needs its venue: free the slot for students and other clubs.
        if ($data['decision'] === 'reject' && $venue && in_array($venue->status, ['pending', 'confirmed'], true)) {
            $venue->cancelByStaff();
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
