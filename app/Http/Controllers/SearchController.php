<?php

/*
 * Search in the top bar (shared by all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 */

namespace App\Http\Controllers;

use App\Models\Club;
use App\Models\EquipmentItem;
use App\Models\Event;
use App\Models\Facility;
use App\Models\User;
use App\Support\Like;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * One search box for every role. Each group of results links to the page
 * that role can open, so a student finds a facility to book while facility
 * staff find the same facility to edit.
 */
class SearchController extends Controller
{
    private const PER_GROUP = 8;

    public function __invoke(Request $request): View
    {
        $me = $request->user();
        $term = trim(mb_substr((string) $request->query('q', ''), 0, 80));
        $groups = [];

        if (mb_strlen($term) >= 2) {
            $like = Like::contains($term);
            $groups = array_filter([
                'Facilities' => $this->facilities($me, $like),
                'Clubs'      => $this->clubs($me, $like),
                'Events'     => $this->events($me, $like),
                'Equipment'  => $this->equipment($me, $like),
                'People'     => $this->people($me, $like),
            ], fn ($rows) => $rows !== []);
        }

        return view('search', ['term' => $term, 'groups' => $groups]);
    }

    private function facilities(User $me, string $like): array
    {
        $staff = $me->isFacilityStaff();
        if (! $staff && $me->role !== 'student') {
            return [];
        }

        return Facility::where('status', '!=', 'inactive')
            ->when(! $staff, fn ($q) => $q->whereIn('bookable_by', ['student', 'both']))
            ->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('type', 'like', $like))
            ->orderBy('name')->limit(self::PER_GROUP)->get()
            ->map(fn ($f) => [
                'title' => $f->name,
                'meta'  => $f->typeLabel().', '.$f->venueName().' (venue '.$f->location.')',
                'url'   => $staff ? route('facilities.edit', $f) : route('facilities.slot', $f),
                'tag'   => $f->status === 'available' ? null : $f->status,
            ])->all();
    }

    private function clubs(User $me, string $like): array
    {
        $admin = $me->role === 'admin';

        return Club::withCount(['memberships as members' => fn ($q) => $q->where('status', 'approved')])
            ->whereIn('status', $admin ? ['approved', 'pending', 'inactive', 'rejected'] : ['approved'])
            ->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('description', 'like', $like))
            ->orderBy('name')->limit(self::PER_GROUP)->get()
            ->map(fn ($c) => [
                'title' => $c->name,
                'meta'  => $c->members.' '.str('member')->plural($c->members),
                'url'   => $admin && $c->status !== 'pending' ? route('admin.clubs.edit', $c)
                    : ($c->status === 'pending' ? route('club-applications.index') : route('clubs.show', $c)),
                'tag'   => $c->status === 'approved' ? null : $c->status,
            ])->all();
    }

    private function events(User $me, string $like): array
    {
        $match = fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', $like)->orWhereHas('club', fn ($c) => $c->where('name', 'like', $like)));

        if ($me->role === 'student') {
            return Event::with('club')->where('status', 'approved')->where('end_datetime', '>=', now())
                ->where($match)->orderBy('start_datetime')->limit(self::PER_GROUP)->get()
                ->map(fn ($e) => [
                    'title' => $e->title,
                    'meta'  => $e->club->name.', '.$e->start_datetime->format('D j M Y, H:i'),
                    'url'   => route('events.show', $e),
                    'tag'   => null,
                ])->all();
        }

        if ($me->role !== 'admin' && ! $me->isAdvisor()) {
            return [];
        }

        return Event::with('club')->whereNotIn('status', ['draft'])
            ->when($me->role !== 'admin', fn ($q) => $q->whereHas('club', fn ($c) => $c->where('advisor_id', $me->id)))
            ->where($match)->orderByDesc('start_datetime')->limit(self::PER_GROUP)->get()
            ->map(fn ($e) => [
                'title' => $e->title,
                'meta'  => $e->club->name.', '.$e->start_datetime->format('D j M Y, H:i'),
                'url'   => route('proposals.review', $e),
                'tag'   => $e->status,
            ])->all();
    }

    private function equipment(User $me, string $like): array
    {
        if (! $me->isFacilityStaff()) {
            return [];
        }

        return EquipmentItem::with('equipment')
            ->where(fn ($q) => $q->where('item_code', 'like', $like)->orWhereHas('equipment', fn ($e) => $e->where('name', 'like', $like)))
            ->orderBy('item_code')->limit(self::PER_GROUP)->get()
            ->map(fn ($i) => [
                'title' => $i->item_code,
                'meta'  => $i->equipment->name.($i->condition_note ? ', '.$i->condition_note : ''),
                'url'   => route('equipment.index', ['q' => $i->item_code]),
                'tag'   => $i->status,
            ])->all();
    }

    private function people(User $me, string $like): array
    {
        if ($me->role !== 'admin') {
            return [];
        }

        return User::with('student', 'staff')
            ->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like)
                ->orWhereHas('student', fn ($s) => $s->where('student_no', 'like', $like))
                ->orWhereHas('staff', fn ($s) => $s->where('staff_no', 'like', $like)))
            ->orderBy('name')->limit(self::PER_GROUP)->get()
            ->map(fn ($u) => [
                'title' => $u->name,
                'meta'  => ucfirst($u->role).', '.($u->student?->student_no ?? $u->staff?->staff_no ?? $u->email),
                'url'   => route('users.show', $u),
                'tag'   => $u->status === 'active' ? null : $u->status,
            ])->all();
    }
}
