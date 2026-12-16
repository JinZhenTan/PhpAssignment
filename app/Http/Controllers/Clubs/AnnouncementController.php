<?php

/*
 * Module 2: Club Management
 * Author: Ng Shao Kang (Member A)
 * Club announcements: the committee posts news with an optional picture, every member
 * gets a notification, and members read them on the club page and on My clubs.
 * The president or secretary can also change the club's logo here.
 */

namespace App\Http\Controllers\Clubs;

use App\Http\Controllers\Controller;
use App\Models\ClubAnnouncement;
use App\Models\ClubMembership;
use App\Support\Images;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    private function mine(Request $request): ClubMembership
    {
        return $request->user()->committeeMembership() ?? abort(403);
    }

    public function index(Request $request): View
    {
        $mine = $this->mine($request);

        return view('committee.announcements', [
            'mine'          => $mine,
            'club'          => $mine->club,
            'announcements' => ClubAnnouncement::with('author')->where('club_id', $mine->club_id)->latest()->paginate(10),
            'memberCount'   => $mine->club->members()->count(),
            'canEditLogo'   => in_array($mine->position, ['president', 'secretary'], true),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $mine = $this->mine($request);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'body'  => ['required', 'string', 'max:2000'],
            'image' => Images::rule(),
        ]);
        // The picture is checked and saved first, so a bad file never leaves a half-made post.
        $path = $request->hasFile('image') ? Images::store($request->file('image'), 'announcements') : null;
        $post = new ClubAnnouncement(['club_id' => $mine->club_id, 'author_id' => $request->user()->id, 'title' => $data['title'], 'body' => $data['body']]);
        $post->image_path = $path;
        $post->save();

        $members = $mine->club->members()->where('student_id', '!=', $request->user()->id)->pluck('student_id');
        Notify::users($members, $mine->club->name.': '.$data['title'], Str::limit($data['body'], 140), 'clubs.show', [$mine->club_id]);

        return back()->with('status', 'Sent to '.$members->count().' '.Str::plural('member', $members->count()).'.');
    }

    public function destroy(Request $request, ClubAnnouncement $announcement): RedirectResponse
    {
        $mine = $this->mine($request);
        abort_unless($announcement->club_id === $mine->club_id, 404);
        Images::delete($announcement->image_path);
        $announcement->delete();

        return back()->with('status', 'Announcement deleted. Members no longer see it.');
    }

    public function logo(Request $request): RedirectResponse
    {
        $mine = $this->mine($request);
        abort_unless(in_array($mine->position, ['president', 'secretary'], true), 403, 'Only the president or secretary changes the club logo.');
        $request->validate(['image' => Images::rule()]);
        Images::apply($request, $mine->club, 'clubs');

        return back()->with('status', $mine->club->name.' logo is updated.');
    }
}
