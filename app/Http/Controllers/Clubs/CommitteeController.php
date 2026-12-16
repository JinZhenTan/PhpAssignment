<?php

/*
 * Module 2: Club Management
 * Author: Ng Shao Kang (Member A)
 * Committee side, scoped to the signed-in student's own club:
 * members, join requests (president or secretary decide), positions and
 * presidency handover (president only). A club always has exactly one president.
 */

namespace App\Http\Controllers\Clubs;

use App\Http\Controllers\Controller;
use App\Models\ClubMembership;
use App\Support\CampusSettings;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use App\Support\ListSort;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class CommitteeController extends Controller
{
    private function mine(Request $request): ClubMembership
    {
        return $request->user()->committeeMembership() ?? abort(403);
    }

    /** Only memberships of the committee member's own club can be touched. */
    private function ofMyClub(ClubMembership $mine, ClubMembership $target): void
    {
        abort_unless($target->club_id === $mine->club_id, 404);
    }

    public function members(Request $request): View
    {
        $mine = $this->mine($request);
        $sort = ListSort::from($request, ['name' => ['Name', 'text'], 'position' => ['Position', 'text'], 'joined' => ['Joined', 'date'], 'merit' => ['Merit', 'number']], 'position');
        $members = ClubMembership::with('student.user')->select('club_memberships.*')
            ->selectSub(fn ($q) => $q->from('merit_records')->selectRaw('COALESCE(SUM(points), 0)')->whereColumn('merit_records.student_id', 'club_memberships.student_id'), 'merit')
            ->where('club_id', $mine->club_id)->where('status', 'approved')
            ->when(in_array($request->position, ['committee', 'member'], true), fn ($q) => $request->position === 'member'
                ? $q->where('position', 'member') : $q->where('position', '!=', 'member'))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('student.user', fn ($u) => $u->where('name', 'like', \App\Support\Like::contains((string) $request->string('q')))))
            ->tap(fn ($q) => $sort->apply($q, [
                'name'     => fn ($q, $dir) => $q->orderBy(User::select('name')->whereColumn('users.id', 'club_memberships.student_id'), $dir),
                'position' => fn ($q, $dir) => $q->orderByRaw("FIELD(position, 'president', 'secretary', 'treasurer', 'member') {$dir}"),
                'joined'   => 'joined_at',
                'merit'    => 'merit',
            ]))->orderBy('joined_at')
            ->paginate(15)->withQueryString();

        return view('committee.members', [
            'mine' => $mine, 'club' => $mine->club->load('advisor.user'), 'members' => $members, 'sort' => $sort,
            'pendingCount' => ClubMembership::where('club_id', $mine->club_id)->where('status', 'pending')->count(),
            'canRemove' => in_array($mine->position, ['president', 'secretary'], true),
        ]);
    }

    public function requests(Request $request): View
    {
        $mine = $this->mine($request);

        return view('committee.requests', [
            'mine' => $mine, 'club' => $mine->club,
            'requests' => ClubMembership::with('student.user')->where('club_id', $mine->club_id)->where('status', 'pending')
                ->orderBy('created_at', $request->query('sort') === 'date-desc' ? 'desc' : 'asc')->get(),
            'newest' => $request->query('sort') === 'date-desc',
            'canDecide' => in_array($mine->position, ['president', 'secretary'], true),
            'retry' => CampusSettings::rule('join_retry_days'),
        ]);
    }

    public function decide(Request $request, ClubMembership $membership): RedirectResponse
    {
        $mine = $this->mine($request);
        $this->ofMyClub($mine, $membership);
        abort_unless(in_array($mine->position, ['president', 'secretary'], true), 403, 'Only the president or secretary decides join requests.');
        $data = $request->validate(['decision' => ['required', 'in:approve,reject']]);
        abort_unless($membership->status === 'pending', 409, 'This request was already decided.');

        $membership->update($data['decision'] === 'approve'
            ? ['status' => 'approved', 'joined_at' => now()]
            : ['status' => 'rejected']);
        $club = $mine->club;
        $data['decision'] === 'approve'
            ? Notify::user($membership->student_id, "Welcome to {$club->name}", "Your request to join {$club->name} was accepted.", 'clubs.show', [$club->id], 'good')
            : Notify::user($membership->student_id, 'Join request not accepted', "{$club->name} did not accept your request to join.", 'clubs.show', [$club->id], 'bad');

        return back()->with('status', $membership->student->user->name.($data['decision'] === 'approve' ? ' is now a member.' : "'s request was turned down."));
    }

    /** The president or secretary removes an ordinary member. Committee members must be moved off their post first. */
    public function remove(Request $request, ClubMembership $membership): RedirectResponse
    {
        $mine = $this->mine($request);
        $this->ofMyClub($mine, $membership);
        abort_unless(in_array($mine->position, ['president', 'secretary'], true), 403, 'Only the president or secretary removes members.');
        $data = $request->validate(['reason' => ['required', 'string', 'max:200']]);
        if ($membership->status !== 'approved' || $membership->position !== 'member') {
            return back()->withErrors(['member' => 'Only ordinary members can be removed. Change a committee member\'s position first.']);
        }
        $name = $membership->student->user->name;
        $membership->delete();
        Notify::user($membership->student_id, "Removed from {$mine->club->name}", "The committee removed you from {$mine->club->name}. Reason: {$data['reason']}", 'clubs.show', [$mine->club_id], 'bad');
        Log::info('Club member removed', ['club' => $mine->club_id, 'student' => $membership->student_id, 'by' => $request->user()->id, 'reason' => $data['reason']]);

        return back()->with('status', "{$name} was removed from the club.");
    }

    public function positions(Request $request): View
    {
        $mine = $this->mine($request);
        $club = $mine->club->load('advisor.user');
        $all = ClubMembership::with('student.user')->where('club_id', $club->id)->where('status', 'approved')->get();

        return view('committee.positions', [
            'mine' => $mine, 'club' => $club,
            'committee' => $all->where('position', '!=', 'member')->sortBy(fn ($m) => array_search($m->position, ['president', 'secretary', 'treasurer'])),
            'members' => $all->where('id', '!=', $mine->id)->sortBy('student.user.name'),
            'isPresident' => $mine->position === 'president',
        ]);
    }

    public function changePosition(Request $request, ClubMembership $membership): RedirectResponse
    {
        $mine = $this->mine($request);
        $this->ofMyClub($mine, $membership);
        abort_unless($mine->position === 'president', 403, 'Only the president changes positions.');
        $data = $request->validate(['position' => ['required', 'in:secretary,treasurer,member']]);
        abort_unless($membership->status === 'approved' && $membership->position !== 'president', 422);
        if ($data['position'] === 'member') {
            // Vacate the post: the holder steps back to ordinary member.
            abort_if($membership->position === 'member', 422);
            $old = $membership->position;
            $membership->update(['position' => 'member']);
            Notify::user($membership->student_id, 'Committee position ended', "You are no longer {$old} of {$mine->club->name}. You stay a member.", 'clubs.show', [$mine->club_id]);
            Log::info('Club position vacated', ['club' => $membership->club_id, 'membership' => $membership->id, 'position' => $old, 'by' => $request->user()->id]);

            return back()->with('status', $membership->student->user->name." is no longer {$old}. The post is vacant.");
        }
        if ($elsewhere = self::committeeElsewhere($membership)) {
            return back()->withErrors(['position' => $membership->student->user->name." is already {$elsewhere}. A student sits on one committee at a time."]);
        }

        DB::transaction(function () use ($membership, $data) {
            // One holder per position: the previous holder becomes a member.
            ClubMembership::where('club_id', $membership->club_id)->where('position', $data['position'])->update(['position' => 'member']);
            $membership->update(['position' => $data['position']]);
        });
        Notify::user($membership->student_id, 'New committee position', "You are now {$data['position']} of {$mine->club->name}.", 'committee.members', [], 'good');
        Log::info('Club position changed', ['club' => $membership->club_id, 'membership' => $membership->id, 'position' => $data['position'], 'by' => $request->user()->id]);

        return back()->with('status', $membership->student->user->name.' is now '.$data['position'].'.');
    }


    public function handover(Request $request): RedirectResponse
    {
        $mine = $this->mine($request);
        abort_unless($mine->position === 'president', 403, 'Only the president hands over.');
        $data = $request->validate([
            'membership_id' => ['required', 'integer'],
            'reason'        => ['required', 'in:Graduating,Stepping down,Other'],
        ]);
        $next = ClubMembership::with('student.user')->where('club_id', $mine->club_id)->where('status', 'approved')
            ->whereKeyNot($mine->id)->find($data['membership_id']);
        if (! $next || $next->student->user->status !== 'active') {
            return back()->withErrors(['membership_id' => 'Choose an active member of '.$mine->club->name.'.']);
        }
        if ($elsewhere = self::committeeElsewhere($next)) {
            return back()->withErrors(['membership_id' => $next->student->user->name." is already {$elsewhere}. A student sits on one committee at a time."]);
        }

        DB::transaction(function () use ($mine, $next) {
            $mine->update(['position' => 'member']);
            $next->update(['position' => 'president']);
        });
        Notify::user($next->student_id, 'You are now president', "{$mine->student->user->name} handed the presidency of {$mine->club->name} to you.", 'committee.members', [], 'good');
        Log::info('Presidency handed over', ['club' => $mine->club_id, 'from' => $mine->student_id, 'to' => $next->student_id, 'reason' => $data['reason']]);

        return redirect()->route('clubs.mine')->with('status', $next->student->user->name.' is now president of '.$mine->club->name.'. You are an ordinary member.');
    }

    /** "president of Computer Society" when the student holds a post in another approved club, else null. */
    public static function committeeElsewhere(ClubMembership $membership): ?string
    {
        $other = ClubMembership::with('club')->where('student_id', $membership->student_id)->where('club_id', '!=', $membership->club_id)
            ->where('status', 'approved')->where('position', '!=', 'member')
            ->whereHas('club', fn ($q) => $q->where('status', 'approved'))->first();

        return $other ? $other->position.' of '.$other->club->name : null;
    }
}
