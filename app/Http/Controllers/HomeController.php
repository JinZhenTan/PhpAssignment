<?php

/*
 * Overview pages for every role (shared by all members).
 * Author: Ng Shao Kang (Member A), with each member's figures from their own module.
 */

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Club;
use App\Models\ClubMembership;
use App\Models\EquipmentLoan;
use App\Models\Event;
use App\Models\FaultReport;
use App\Models\Registration;
use App\Models\Restriction;
use App\Services\BookingService;
use App\Services\EventService;
use App\Services\LoanService;
use App\Support\CalendarFeed;
use App\Support\ServiceClient;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request, BookingService $bookings, EventService $events, LoanService $loans): View
    {
        $user = $request->user();
        $bookings->sweepNoShows();
        $events->completeFinished();
        $loans->sweepOverdue();
        $data = ['user' => $user, 'committee' => $user->committeeMembership(),
            'week' => CalendarFeed::for($user)->between(today(), today()->addDays(6))->groupBy(fn ($e) => $e['start']->toDateString())];

        if ($user->role === 'student') {
            $merit = ServiceClient::get("students/{$user->id}/merit");
            $data += [
                'bookings' => Booking::with('facility')->where('student_id', $user->id)->where('booking_type', 'personal')->where('status', 'confirmed')->orderBy('start_datetime')->take(4)->get(),
                'tickets'  => Registration::with('event')->where('student_id', $user->id)->whereIn('status', ['registered', 'waitlisted'])
                    ->whereHas('event', fn ($q) => $q->where('status', 'approved'))->get()->sortBy('event.start_datetime')->take(4),
                'loans'    => EquipmentLoan::with('lines.equipment', 'lines.item')->where('student_id', $user->id)->whereIn('status', ['requested', 'collected', 'overdue'])->get(),
                'merit'    => ServiceClient::ok($merit) ? $merit['totalPoints'] : null,
                'bans'     => $user->restrictions()->current()->get(),
                'pendingRequests' => $data['committee'] ? ClubMembership::where('club_id', $data['committee']->club_id)->where('status', 'pending')->count() : 0,
            ];

            return view('home.student', $data);
        }

        if ($user->isFacilityStaff()) {
            $data += [
                'today'      => Booking::where('booking_type', 'personal')->whereDate('start_datetime', today())->whereIn('status', ['confirmed', 'checked_in', 'no_show'])->get(),
                'onLoan'     => EquipmentLoan::whereIn('status', ['collected', 'overdue'])->get(),
                'faults'     => FaultReport::with('facility', 'reporter')->where('status', '!=', 'resolved')->orderByRaw("FIELD(priority, 'high', 'medium', 'low')")->take(5)->get(),
                'openFaults' => FaultReport::where('status', '!=', 'resolved')->count(),
                'closed'     => \App\Models\Facility::where('status', 'under_maintenance')->count(),
                'venues'     => Booking::with('facility')->where('booking_type', 'club')->where('status', 'pending')->orderBy('start_datetime')->take(5)->get(),
                'toCollect'  => EquipmentLoan::where('status', 'requested')->count(),
            ];
        }
        if ($user->role === 'admin') {
            $data += [
                'clubApps'  => Club::where('status', 'pending')->count(),
                'eventApps' => Event::where('status', 'pending')->count(),
                'bans'      => Restriction::current()->count(),
                'noPresident' => Club::where('status', 'approved')->whereDoesntHave('memberships', fn ($q) => $q->where('position', 'president')->where('status', 'approved')
                    ->whereHas('student.user', fn ($u) => $u->where('status', 'active')))->pluck('name'),
            ];
        }
        if ($user->isAdvisor()) {
            $data += [
                'advised'  => Club::withCount(['memberships as members' => fn ($q) => $q->where('status', 'approved')])->where('advisor_id', $user->id)->where('status', 'approved')->get(),
                'toReview' => Event::with('club')->where('status', 'pending')->whereHas('club', fn ($q) => $q->where('advisor_id', $user->id))->get(),
            ];
        }

        return view('home.staff', $data);
    }
}
