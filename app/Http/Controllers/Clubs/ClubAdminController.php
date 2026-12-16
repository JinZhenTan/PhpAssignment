<?php

/*
 * Module 2: Club Management
 * Author: Ng Shao Kang (Member A)
 * Student Affairs: review new club applications, change a club's name,
 * description or advisor, appoint a president when nobody handed over, close a club.
 */

namespace App\Http\Controllers\Clubs;

use App\Http\Controllers\Controller;
use App\Models\Club;
use App\Models\ClubMembership;
use App\Models\Event;
use App\Models\Restriction;
use App\Models\Staff;
use App\Models\User;
use App\Services\EventService;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use App\Support\ListSort;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use App\Support\Images;

class ClubAdminController extends Controller
{
    public function applications(Request $request): View
    {
        $newest = $request->query('sort') === 'date-desc';
        $apps = Club::with(['advisor.user', 'memberships.student.user'])->where('status', 'pending')->orderBy('created_at', $newest ? 'desc' : 'asc')->get();
        $bans = Restriction::current()->whereIn('user_id', $apps->flatMap->memberships->pluck('student_id'))->pluck('type', 'user_id');

        return view('admin.club-applications', compact('apps', 'bans'));
    }

    public function decide(Request $request, Club $club): RedirectResponse
    {
        abort_unless($club->status === 'pending', 409, 'This application was already decided.');
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'comment'  => ['nullable', 'required_if:decision,reject', 'string', 'max:255'],
        ], ['comment.required_if' => 'Give the founder a reason when you reject.']);
        $founding = $club->memberships()->with('student.user')->where('position', 'president')->first();
        if ($data['decision'] === 'approve' && $founding && ($elsewhere = CommitteeController::committeeElsewhere($founding))) {
            return back()->withErrors(['decision' => "{$founding->student->user->name} is now {$elsewhere}. A student sits on one committee at a time, so they must step down there before this club is approved."]);
        }

        DB::transaction(function () use ($club, $data) {
            if ($data['decision'] === 'approve') {
                $club->update(['status' => 'approved']);
                $club->memberships()->update(['status' => 'approved', 'joined_at' => now()]);
            } else {
                $club->update(['status' => 'rejected']);
                $club->memberships()->update(['status' => 'rejected']);
            }
        });
        $founder = $club->memberships()->where('position', 'president')->value('student_id');
        $data['decision'] === 'approve'
            ? Notify::user($founder, 'Club approved', "{$club->name} is approved. You are its president and can now take members.", 'committee.members', [], 'good')
            : Notify::user($founder, 'Club application not approved', "{$club->name} was not approved. Reason: {$data['comment']}", 'clubs.mine', [], 'bad');
        Log::info('Club application decided', ['club' => $club->id, 'decision' => $data['decision'], 'comment' => $data['comment'] ?? null]);

        return redirect()->route('club-applications.index')->with('status', $club->name.($data['decision'] === 'approve' ? ' is approved and open.' : ' was rejected.'));
    }

    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), ['approved', 'inactive'], true) ? $request->query('status') : null;
        $search = trim((string) $request->query('q', ''));
        $clubs = Club::with('advisor.user')->withCount(['memberships as members_count' => fn ($q) => $q->where('status', 'approved')])
            ->whereIn('status', $status ? [$status] : ['approved', 'inactive'])
            ->when($search !== '', fn ($q) => $q->where('name', 'like', \App\Support\Like::contains($search)))
            ->orderByRaw("FIELD(status, 'approved', 'inactive')")->orderBy('name')->get();
        $presidents = ClubMembership::with('student.user')->where('position', 'president')->where('status', 'approved')->get()->keyBy('club_id');
        $sort = ListSort::from($request, ['name' => ['Club', 'text'], 'president' => ['President', 'text'], 'advisor' => ['Advisor', 'text'], 'members' => ['Members', 'number'], 'status' => ['Status', 'text']], 'status');
        $clubs = $sort->collection($clubs, [
            'name'      => fn ($c) => $c->name,
            'president' => fn ($c) => $presidents->get($c->id)?->student->user->name ?? '',
            'advisor'   => fn ($c) => $c->advisor?->user->name ?? '',
            'members'   => fn ($c) => $c->members_count,
            'status'    => fn ($c) => ($c->status === 'approved' ? 0 : 1).$c->name,
        ]);

        return view('admin.clubs', compact('clubs', 'presidents', 'sort', 'status', 'search'));
    }

    public function edit(Club $club): View
    {
        return view('admin.club-edit', [
            'club'      => $club->load('advisor.user'),
            'president' => $club->president(),
            'members'   => ClubMembership::with('student.user')->where('club_id', $club->id)->where('status', 'approved')
                ->whereHas('student.user', fn ($q) => $q->where('status', 'active'))->get()->sortBy('student.user.name'),
            'advisors'  => Staff::with('user')->whereHas('user', fn ($q) => $q->where('status', 'active'))
                ->where('department', '!=', User::FACILITIES_DEPARTMENT)->get()->sortBy('user.name'),
        ]);
    }

    public function update(Request $request, Club $club, EventService $events): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100', Rule::unique('clubs')->ignore($club->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'advisor_id'  => ['required', 'exists:staff,user_id'],
            'status'      => ['required', 'in:approved,inactive'],
        ]);
        $request->validate(['image' => Images::rule()]);
        $closing = $club->status === 'approved' && $data['status'] === 'inactive';
        $called = DB::transaction(function () use ($club, $data, $closing, $events) {
            $club->update($data);
            if (! $closing) {
                return 0;
            }
            // An inactive club cannot run events: call off the upcoming ones, give their venues back, tell everyone.
            $upcoming = Event::with('venueBooking', 'club')->where('club_id', $club->id)->whereIn('status', ['draft', 'pending', 'approved'])->where('start_datetime', '>', now())->get();
            $upcoming->each(fn ($event) => $events->cancelEvent($event, $club->name.' is inactive.', 'cancelled', false));
            ClubMembership::where('club_id', $club->id)->where('status', 'pending')->update(['status' => 'rejected']);
            Notify::users($club->members()->pluck('student_id'), "{$club->name} is inactive", 'Student Affairs set the club inactive. Its upcoming events are cancelled.', 'clubs.show', [$club->id], 'bad');

            return $upcoming->count();
        });
        Images::apply($request, $club, 'clubs');
        Log::info('Club changed by Student Affairs', ['club' => $club->id, 'changes' => $club->getChanges(), 'by' => $request->user()->id]);

        return back()->with('status', 'Club saved.'.($closing ? " {$called} upcoming ".\Illuminate\Support\Str::plural('event', $called).' cancelled and pending join requests closed.' : ''));
    }

    public function appoint(Request $request, Club $club): RedirectResponse
    {
        $data = $request->validate(['membership_id' => ['required', 'integer']]);
        $next = ClubMembership::with('student.user')->where('club_id', $club->id)->where('status', 'approved')->findOrFail($data['membership_id']);
        if ($next->student->user->status !== 'active') {
            return back()->withErrors(['membership_id' => 'Choose an active member.']);
        }
        if ($elsewhere = CommitteeController::committeeElsewhere($next)) {
            return back()->withErrors(['membership_id' => $next->student->user->name." is already {$elsewhere}. A student sits on one committee at a time."]);
        }

        DB::transaction(function () use ($club, $next) {
            ClubMembership::where('club_id', $club->id)->where('position', 'president')->update(['position' => 'member']);
            $next->update(['position' => 'president']);
        });
        Notify::user($next->student_id, 'You are now president', "Student Affairs appointed you president of {$club->name}.", 'committee.members', [], 'good');
        Log::info('President appointed by Student Affairs', ['club' => $club->id, 'student' => $next->student_id, 'by' => $request->user()->id]);

        return back()->with('status', $next->student->user->name.' is now president of '.$club->name.'.');
    }
}
