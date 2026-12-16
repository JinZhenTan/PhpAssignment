<?php

/*
 * Module 1: User and Role Management
 * Author: Ng Shao Kang (Member A)
 * Admin (Student Affairs): list users, edit the university record, change role and
 * status, create staff accounts. Deactivation is blocked while the user is a club
 * president or still has equipment out (checked through Member D's getActiveLoans service).
 */

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Models\Club;
use App\Models\ClubMembership;
use App\Models\User;
use App\Patterns\FactoryMethod\UserProfileFactory;
use App\Support\Csv;
use App\Support\Notify;
use App\Support\ServiceClient;
use Illuminate\Http\RedirectResponse;
use App\Support\ListSort;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserAdminController extends Controller
{
    public function index(Request $request): View|StreamedResponse
    {
        $query = User::with(['student', 'staff'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = \App\Support\Like::contains((string) $request->string('q'));
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('email', 'like', $term)
                    ->orWhereHas('student', fn ($s) => $s->where('student_no', 'like', $term))
                    ->orWhereHas('staff', fn ($s) => $s->where('staff_no', 'like', $term)));
            })
            ->when(in_array($request->role, ['student', 'staff', 'admin'], true), fn ($q) => $q->where('role', $request->role))
            ->when(in_array($request->status, ['active', 'inactive'], true), fn ($q) => $q->where('status', $request->status));
        $sort = ListSort::from($request, ['name' => ['Name', 'text'], 'role' => ['Role', 'text'], 'status' => ['Status', 'text'], 'joined' => ['Added', 'date']], 'name');
        $sort->apply($query, ['name' => 'name', 'role' => 'role', 'status' => 'status', 'joined' => 'created_at'])->orderBy('name');
        if ($request->query('format') === 'csv') {
            // Same filters as the list; passwords and tokens are never exported.
            return Csv::download('users-'.now()->format('Ymd').'.csv', ['Name', 'Email', 'Role', 'Status', 'Student or staff ID', 'Programme or department', 'Year', 'Phone', 'Created'],
                $query->get()->map(fn ($u) => [$u->name, $u->email, $u->role, $u->status, $u->student?->student_no ?? $u->staff?->staff_no,
                    $u->student?->programme ?? $u->staff?->department, $u->student?->year_of_study, $u->phone, $u->created_at?->format('Y-m-d')]));
        }
        $users = $query->paginate(12)->withQueryString();

        return view('users.index', compact('users', 'sort'));
    }

    public function show(User $user): View
    {
        $user->load(['student.memberships.club', 'staff', 'restrictions']);
        $loans = $this->activeLoans($user);

        return view('users.show', [
            'user'      => $user,
            'blockers'  => $this->deactivationBlockers($user, $loans),
            'loans'     => $loans,
            'merit'     => $user->student?->meritRecords()->sum('points') ?? 0,
            'noShows'   => $user->student?->bookings()->where('status', 'no_show')->where('start_datetime', '>=', now()->subDays(30))->count() ?? 0,
            'programmes'=> \App\Http\Controllers\Auth\RegisterController::PROGRAMMES,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:100'],
            'email'         => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone'         => ['nullable', 'regex:/^[0-9+\-\s]{9,20}$/'],
            'role'          => ['required', 'in:student,staff,admin'],
            'status'        => ['required', 'in:active,inactive'],
            'student_no'    => [Rule::requiredIf((bool) $user->student), 'nullable', Rule::unique('students')->ignore($user->id, 'user_id')],
            'programme'     => ['nullable', 'string', 'max:10'],
            'year_of_study' => ['nullable', 'integer', 'between:1,4'],
            'staff_no'      => [Rule::requiredIf((bool) $user->staff), 'nullable', Rule::unique('staff')->ignore($user->id, 'user_id')],
            'department'    => ['nullable', 'string', 'max:100'],
            'position'      => ['nullable', 'string', 'max:100'],
        ]);

        if ($data['role'] !== $user->role && ($data['role'] === 'student') !== (bool) $user->student) {
            return back()->withErrors(['role' => 'A student account cannot become staff, or the other way round. Create a new account instead.']);
        }
        // An admin cannot lock themself out. Whoever makes the change is an active admin, so the system never runs out of admins.
        if ($user->is($request->user()) && ($data['role'] !== 'admin' || $data['status'] === 'inactive')) {
            return back()->withErrors(['role' => 'You cannot remove your own admin access or deactivate your own account. Ask another admin to do it.']);
        }
        if ($data['status'] === 'inactive' && $user->status === 'active') {
            if ($blockers = $this->deactivationBlockers($user, $this->activeLoans($user))) {
                return back()->withErrors(['status' => 'Cannot deactivate: '.implode(' ', $blockers)]);
            }
        }

        $deactivated = $data['status'] === 'inactive' && $user->status === 'active';
        $user->update(collect($data)->only(['name', 'email', 'phone', 'role', 'status'])->all());
        $freed = $deactivated && $user->student ? $this->releaseFutureHolds($user) : '';
        $user->student?->update(collect($data)->only(['student_no', 'programme', 'year_of_study'])->filter()->all());
        $user->staff?->update(collect($data)->only(['staff_no', 'department', 'position'])->filter()->all());
        Log::info('User record changed', ['user' => $user->id, 'by' => $request->user()->id, 'changes' => $user->getChanges()]);

        return back()->with('status', 'Saved. The change is logged with your name.'.$freed);
    }

    public function create(): View
    {
        return view('users.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type'       => ['required', 'in:staff,admin'],
            'name'       => ['required', 'string', 'max:100'],
            'email'      => ['required', 'email', 'max:255', 'regex:/@tarc\.edu\.my$/i', 'unique:users,email'],
            'staff_no'   => ['required', 'string', 'max:20', 'unique:staff,staff_no'],
            'department' => ['required', 'string', 'max:100'],
            'position'   => ['nullable', 'string', 'max:100'],
        ], ['email.regex' => 'Use a TAR UMT staff email (name@tarc.edu.my).']);

        // A random password is set; the new staff member sets their own through the reset link.
        $user = UserProfileFactory::for($data['type'])->createAccount($data + ['password' => \Illuminate\Support\Str::password(24)]);

        return redirect()->route('users.show', $user)->with('status', 'Staff account created. Send them a password reset link to sign in.');
    }

    public function sendReset(User $user): RedirectResponse
    {
        $status = PasswordBroker::sendResetLink(['email' => $user->email]);

        return back()->with('status', $status === PasswordBroker::RESET_LINK_SENT
            ? 'Password reset link sent to '.$user->email.'.'
            : 'Could not send the link: '.__($status));
    }

    /** Consumes Member D's getActiveLoans web service over HTTP. */
    private function activeLoans(User $user): ?array
    {
        if ($user->role !== 'student') {
            return [];
        }
        $res = ServiceClient::get("students/{$user->id}/loans");

        return ServiceClient::ok($res) ? ($res['loans'] ?? []) : null;
    }

    private function deactivationBlockers(User $user, ?array $loans): array
    {
        $out = [];
        $presidency = ClubMembership::with('club')->where('student_id', $user->id)->where('position', 'president')->where('status', 'approved')->first();
        if ($presidency) {
            $out[] = "{$user->name} is president of {$presidency->club->name}. They must hand over first, or appoint a new president in Clubs.";
        }
        $advised = Club::where('advisor_id', $user->id)->whereIn('status', ['approved', 'pending'])->pluck('name');
        if ($advised->isNotEmpty()) {
            $out[] = "{$user->name} advises {$advised->join(', ', ' and ')}. Choose another advisor in Clubs first.";
        }
        if ($loans === null) {
            $out[] = 'The equipment service did not answer, so equipment on loan could not be checked.';
        } elseif (count($loans) > 0) {
            $out[] = "{$user->name} still has ".count($loans).' '.\Illuminate\Support\Str::plural('loan', count($loans)).' out.';
        }

        return $out;
    }

    /** An inactive student gives back future facility slots and event places, so others can use them. */
    private function releaseFutureHolds(User $user): string
    {
        $bookings = \App\Models\Booking::where('student_id', $user->id)->where('booking_type', 'personal')
            ->whereIn('status', ['pending', 'confirmed'])->where('start_datetime', '>', now())->get();
        $bookings->each(fn ($b) => $b->cancelByStaff());
        $events = app(\App\Services\EventService::class);
        $places = \App\Models\Registration::with('event', 'attendance')->where('student_id', $user->id)->whereIn('status', ['registered', 'waitlisted'])
            ->whereHas('event', fn ($q) => $q->where('start_datetime', '>', now()))->get();
        $places->each(fn ($r) => $events->cancelRegistration($r));
        ClubMembership::where('student_id', $user->id)->where('status', 'pending')->delete();
        // A secretary or treasurer who leaves campus frees the post for the president to fill.
        $posts = ClubMembership::with('club')->where('student_id', $user->id)->where('status', 'approved')->whereIn('position', ['secretary', 'treasurer'])->get();
        $vacated = $posts->map(fn ($m) => "{$m->position} of {$m->club->name}")->join(', ');
        $posts->each(function ($m) use ($user) {
            $post = $m->position;
            $m->update(['position' => 'member']);
            Notify::committee($m->club, 'Committee post vacant', "{$user->name} is no longer {$post}: the account was deactivated. Appoint someone in Positions.", 'committee.positions');
        });

        return ($bookings->isEmpty() && $places->isEmpty() ? '' : ' Released '.$bookings->count().' future '.\Illuminate\Support\Str::plural('booking', $bookings->count()).' and '.$places->count().' event '.\Illuminate\Support\Str::plural('place', $places->count()).'.')
            .($vacated ? " The post {$vacated} is now vacant." : '');
    }
}
