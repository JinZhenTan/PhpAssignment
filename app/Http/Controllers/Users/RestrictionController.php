<?php

/*
 * Module 1: User and Role Management
 * Author: Ng Shao Kang (Member A)
 * Bans: created automatically by the no-show and loan rules (through the
 * createRestriction service) or by admin with a reason; lifted by admin only.
 */

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Models\Restriction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class RestrictionController extends Controller
{
    public function index(Request $request): View
    {
        $ended = $request->query('tab') === 'ended';
        $query = Restriction::with('user.student')->latest('start_date');
        $ended
            ? $query->where(fn ($q) => $q->where('status', 'lifted')->orWhere('end_date', '<', now()->toDateString()))
            : $query->current();

        return view('users.restrictions', [
            'restrictions' => $query->paginate(15)->withQueryString(),
            'ended'        => $ended,
            'activeCount'  => Restriction::current()->count(),
            'students'     => User::where('role', 'student')->where('status', 'active')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:students,user_id'],
            'type'    => ['required', 'in:booking_ban,borrowing_ban'],
            'reason'  => ['required', 'string', 'max:255'],
            'days'    => ['required', 'integer', 'between:1,180'],
        ]);
        if (Restriction::current()->where('user_id', $data['user_id'])->where('type', $data['type'])->exists()) {
            return back()->withErrors(['user_id' => 'This student already has an active ban of that type.']);
        }

        Restriction::create([
            'user_id' => $data['user_id'], 'type' => $data['type'], 'status' => 'active',
            'reason' => $data['reason'].' (by '.$request->user()->name.')',
            'start_date' => now()->toDateString(), 'end_date' => now()->addDays((int) $data['days'])->toDateString(),
        ])->tellStudent();

        return back()->with('status', 'Ban added. The student is notified.');
    }

    public function lift(Request $request, Restriction $restriction): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:200']]);
        // Only a ban still in force can be lifted; an ended one keeps its real end date.
        abort_unless(Restriction::current()->whereKey($restriction->id)->exists(), 409, 'This ban has already ended.');
        $restriction->update(['status' => 'lifted', 'end_date' => now()->toDateString()]);
        $restriction->tellStudent(lifted: true);
        Log::info('Ban lifted', ['restriction' => $restriction->id, 'by' => $request->user()->id, 'reason' => $data['reason']]);

        return back()->with('status', 'Ban lifted. The reason is logged.');
    }
}
