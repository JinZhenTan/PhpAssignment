<?php

/*
 * Module 2: Club Management
 * Author: Ng Shao Kang (Member A)
 * Student side: my memberships, find a club, ask to join, withdraw, leave,
 * and apply to start a new club (Student Affairs approves it).
 */

namespace App\Http\Controllers\Clubs;

use App\Http\Controllers\Controller;
use App\Models\Club;
use App\Models\ClubAnnouncement;
use App\Models\ClubMembership;
use App\Models\Event;
use App\Models\Staff;
use App\Models\Student;
use App\Models\User;
use App\Support\CampusSettings;
use Illuminate\Http\RedirectResponse;
use App\Support\ListSort;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use App\Support\Images;

class ClubController extends Controller
{
    public function mine(Request $request): View
    {
        $me = $request->user()->id;
        $memberships = ClubMembership::with(['club.advisor.user'])->where('student_id', $me)
            ->whereIn('status', ['approved', 'pending'])
            ->whereHas('club', fn ($q) => $q->where('status', 'approved'))
            ->orderByRaw("FIELD(status, 'approved', 'pending')")->get();

        $clubs = Club::with('advisor.user')->withCount(['memberships as members_count' => fn ($q) => $q->where('status', 'approved')])
            ->where('status', 'approved')
            ->whereDoesntHave('memberships', fn ($q) => $q->where('student_id', $me)->whereIn('status', ['approved', 'pending']))
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', \App\Support\Like::contains((string) $request->string('q'))))
            ->get();
        $sort = ListSort::from($request, ['name' => ['Club', 'text'], 'members' => ['Members', 'number'], 'advisor' => ['Advisor', 'text']], 'name');
        $clubs = $sort->collection($clubs, [
            'name'    => fn ($c) => $c->name,
            'members' => fn ($c) => $c->members_count,
            'advisor' => fn ($c) => $c->advisor?->user->name ?? '',
        ]);

        $rejected = ClubMembership::where('student_id', $me)->where('status', 'rejected')->pluck('updated_at', 'club_id');
        $application = ClubMembership::with('club')->where('student_id', $me)->where('position', 'president')
            ->whereHas('club', fn ($q) => $q->whereIn('status', ['pending', 'rejected']))->latest()->first();

        // Each club's next approved event, for the membership cards.
        $nextEvents = Event::where('status', 'approved')->where('start_datetime', '>', now())
            ->whereIn('club_id', $memberships->where('status', 'approved')->pluck('club_id'))
            ->orderBy('start_datetime')->get()->unique('club_id')->keyBy('club_id');

        // The newest announcements from the clubs the student belongs to.
        $news = ClubAnnouncement::with('club')->whereIn('club_id', $memberships->where('status', 'approved')->pluck('club_id'))
            ->latest()->take(5)->get();

        return view('clubs.mine', compact('memberships', 'clubs', 'rejected', 'application', 'nextEvents', 'sort', 'news'));
    }

    /** A club's own page: what it does, who runs it, and its events. Anyone signed in can look. */
    public function show(Request $request, Club $club): View
    {
        $me = $request->user();
        abort_unless(in_array($club->status, ['approved', 'inactive'], true) || $me->role === 'admin', 404);
        $membership = $me->role === 'student' ? ClubMembership::where('club_id', $club->id)->where('student_id', $me->id)->first() : null;
        $retry = CampusSettings::rule('join_retry_days');

        return view('clubs.show', [
            'me'         => $me,
            'club'       => $club->load('advisor.user'),
            'committee'  => $club->memberships()->with('student.user')->where('status', 'approved')->where('position', '!=', 'member')
                ->orderByRaw("FIELD(position, 'president', 'secretary', 'treasurer')")->get(),
            'memberCount' => $club->members()->count(),
            'upcoming'   => Event::with('venueBooking.facility')->where('club_id', $club->id)->where('status', 'approved')->where('start_datetime', '>', now())
                ->whereHas('venueBooking', fn ($q) => $q->where('status', 'confirmed'))->orderBy('start_datetime')->take(6)->get(),
            'past'       => Event::where('club_id', $club->id)->where('status', 'completed')->withCount(['registrations as attended' => fn ($q) => $q->whereHas('attendance')])
                ->latest('start_datetime')->take(5)->get(),
            'membership' => $membership,
            // Announcements are for the club's own people: members, its advisor and Student Affairs.
            'announcements' => $club->canReadAnnouncements($me) ? $club->announcements()->with('author')->latest()->take(10)->get() : null,
            'askAgainOn' => $membership?->status === 'rejected' && $membership->updated_at->gt(now()->subDays($retry)) ? $membership->updated_at->copy()->addDays($retry) : null,
        ]);
    }

    public function join(Request $request, Club $club): RedirectResponse
    {
        abort_unless($club->status === 'approved', 404);
        $me = $request->user()->id;
        $existing = ClubMembership::where('club_id', $club->id)->where('student_id', $me)->first();

        if ($existing && in_array($existing->status, ['approved', 'pending'], true)) {
            return back()->withErrors(['club' => 'You already asked to join '.$club->name.'.']);
        }
        $retry = CampusSettings::rule('join_retry_days');
        if ($existing && $existing->updated_at->gt(now()->subDays($retry))) {
            return back()->withErrors(['club' => "{$club->name} turned down your request. You can ask again on ".$existing->updated_at->addDays($retry)->format('j M').'.']);
        }

        ClubMembership::updateOrCreate(
            ['club_id' => $club->id, 'student_id' => $me],
            ['position' => 'member', 'status' => 'pending', 'joined_at' => null],
        );

        return back()->with('status', 'Request sent to the '.$club->name.' committee.');
    }

    public function withdraw(Request $request, Club $club): RedirectResponse
    {
        ClubMembership::where('club_id', $club->id)->where('student_id', $request->user()->id)->where('status', 'pending')->delete();

        return back()->with('status', 'Request withdrawn.');
    }

    public function leave(Request $request, Club $club): RedirectResponse
    {
        $m = ClubMembership::where('club_id', $club->id)->where('student_id', $request->user()->id)->where('status', 'approved')->firstOrFail();
        if ($m->position === 'president') {
            return back()->withErrors(['club' => 'Hand over the presidency before you leave '.$club->name.'.']);
        }
        $m->delete();

        return back()->with('status', 'You left '.$club->name.'.');
    }

    public function create(): View
    {
        return view('clubs.create', [
            'advisors' => Staff::with('user')->whereHas('user', fn ($q) => $q->where('status', 'active'))
                ->where('department', '!=', User::FACILITIES_DEPARTMENT)->get()->sortBy('user.name'),
            'min' => CampusSettings::rule('founding_members_min'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $min = CampusSettings::rule('founding_members_min');
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100', 'unique:clubs,name'],
            'description' => ['required', 'string', 'max:1000'],
            'advisor_id'  => ['required', 'exists:staff,user_id'],
            'members'     => ['required', 'string'],
            'image'       => Images::rule(),
        ], ['name.unique' => 'A club with this name already exists.']);

        $me = $request->user();
        $ids = collect(preg_split('/[\s,;]+/', strtoupper($data['members']), -1, PREG_SPLIT_NO_EMPTY))->unique()
            ->reject(fn ($no) => $no === $me->student->student_no);
        $students = Student::whereIn('student_no', $ids)->whereHas('user', fn ($q) => $q->where('status', 'active'))->get();

        if ($missing = $ids->diff($students->pluck('student_no'))->implode(', ')) {
            return back()->withInput()->withErrors(['members' => "No active student with ID: {$missing}."]);
        }
        if ($students->count() + 1 < $min) {
            return back()->withInput()->withErrors(['members' => "A new club needs at least {$min} founding members, including you. You listed ".($students->count() + 1).'.']);
        }
        if ($post = $me->committeeMembership()) {
            return back()->withInput()->withErrors(['name' => "You are {$post->position} of {$post->club->name}. A student sits on one committee at a time, so hand over first."]);
        }
        if (ClubMembership::where('student_id', $me->id)->where('position', 'president')->whereHas('club', fn ($q) => $q->where('status', 'pending'))->exists()) {
            return back()->withInput()->withErrors(['name' => 'You already have a club application waiting for Student Affairs.']);
        }

        $club = DB::transaction(function () use ($data, $me, $students) {
            $club = Club::create(['name' => $data['name'], 'description' => $data['description'], 'advisor_id' => $data['advisor_id'], 'status' => 'pending']);
            ClubMembership::create(['club_id' => $club->id, 'student_id' => $me->id, 'position' => 'president', 'status' => 'pending']);
            foreach ($students as $s) {
                ClubMembership::create(['club_id' => $club->id, 'student_id' => $s->user_id, 'position' => 'member', 'status' => 'pending']);
            }

            return $club;
        });
        Images::apply($request, $club, 'clubs');

        return redirect()->route('clubs.mine')->with('status', 'Application sent to Student Affairs. You become president if it is approved.');
    }
}
