<?php

/*
 * Module 3: Facility Management and Fault Reporting
 * Author: Tan Jin Zhen (Member B)
 * Anyone reports a fault, or says "Me too" on one already open instead of filing it twice.
 * Facility staff start the repair, close the facility (which cancels its future bookings)
 * and mark it fixed with an optional repair note and "after" photo (which reopens it).
 */

namespace App\Http\Controllers\Facilities;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\FaultReport;
use App\Services\BookingService;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use App\Support\ListSort;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use App\Support\Images;

class FaultController extends Controller
{
    public function create(Request $request): View
    {
        $me = $request->user()->id;
        // My reports and the ones I said "Me too" on, so both hear about the repair.
        $mine = FaultReport::with('facility')->withCount('supporters')
            ->where(fn ($q) => $q->where('reported_by', $me)->orWhereHas('supporters', fn ($s) => $s->where('users.id', $me)))
            ->when(in_array($request->query('status'), ['open', 'in_progress', 'resolved'], true), fn ($q) => $q->where('status', $request->query('status')))
            ->latest()->take(8)->get();

        return view('facilities.report-fault', [
            'facilities' => Facility::where('status', '!=', 'inactive')->orderBy('location')->orderBy('name')->get()->groupBy(fn ($f) => $f->venueName().' ('.$f->location.')'),
            'mine' => $mine,
            'status' => $request->query('status'),
            'preselect' => $request->integer('facility'),
            // Faults not fixed yet, so a student can add to one instead of reporting it again.
            'open' => FaultReport::with('facility')->withCount('supporters')->where('status', '!=', 'resolved')->latest()->take(40)->get(),
            'supported' => DB::table('fault_report_supporters')->where('user_id', $me)->pluck('fault_report_id')->all(),
        ]);
    }

    /** "Me too": the student has the same problem, so the report counts one more person. */
    public function support(Request $request, FaultReport $fault): RedirectResponse
    {
        if ($fault->status === 'resolved') {
            return back()->withErrors(['support' => 'That fault is already fixed. Report it again if it came back.']);
        }
        if ($fault->reported_by === $request->user()->id) {
            return back()->withErrors(['support' => 'You reported this one yourself.']);
        }
        $fault->supporters()->syncWithoutDetaching([$request->user()->id]);

        return back()->with('status', 'Added. '.($fault->supporters()->count() + 1).' people have this problem at '.$fault->facility->name.'; you will hear when it is fixed.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'facility_id' => ['required', 'exists:facilities,id'],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
            'priority'    => ['required', 'in:low,medium,high'],
        ], ['description.min' => 'Say where it is and what you saw (at least 10 characters).']);
        $request->validate(['image' => Images::rule()]);

        $report = FaultReport::create($data + ['reported_by' => $request->user()->id, 'status' => 'open']);
        Images::apply($request, $report, 'faults');

        return back()->with('status', 'Report sent to Facilities Management.');
    }

    public function index(Request $request): View
    {
        $fixed = $request->query('tab') === 'fixed';
        $sort = ListSort::from($request, ['facility' => ['Facility', 'text'], 'reported' => ['Reported', 'date'], 'priority' => ['Urgency', 'text'], 'status' => ['Status', 'text']],
            $fixed ? 'reported' : 'priority', $fixed ? 'desc' : 'asc');
        $priority = in_array($request->query('priority'), ['high', 'medium', 'low'], true) ? $request->query('priority') : null;
        $faults = FaultReport::with(['facility', 'reporter', 'assignee.user'])->withCount('supporters')
            ->when($fixed, fn ($q) => $q->where('status', 'resolved'), fn ($q) => $q->where('status', '!=', 'resolved'))
            ->when($priority, fn ($q) => $q->where('priority', $priority));
        $sort->apply($faults, [
            'facility' => fn ($q, $dir) => $q->orderBy(Facility::select('name')->whereColumn('facilities.id', 'fault_reports.facility_id'), $dir),
            'reported' => 'created_at',
            'priority' => fn ($q, $dir) => $q->orderByRaw("FIELD(priority, 'high', 'medium', 'low') {$dir}"),
            'status'   => 'status',
        ])->oldest();

        return view('facilities.faults', [
            'fixed' => $fixed,
            'sort' => $sort,
            'priority' => $priority,
            'faults' => $faults->paginate(15)->withQueryString(),
            'openCount' => FaultReport::where('status', '!=', 'resolved')->count(),
        ]);
    }

    public function startRepair(Request $request, FaultReport $fault): RedirectResponse
    {
        abort_unless($fault->status === 'open', 409);
        $fault->update(['status' => 'in_progress', 'assigned_to' => $request->user()->staff ? $request->user()->id : null]);

        return back()->with('status', 'Repair started for '.$fault->facility->name.'.');
    }

    public function closeFacility(Request $request, FaultReport $fault, BookingService $bookings): RedirectResponse
    {
        // A fixed fault cannot close a facility: nothing would be left to mark fixed and reopen it.
        abort_if($fault->status === 'resolved', 409, 'This fault is already fixed.');
        $facility = $fault->facility;
        $cancelled = DB::transaction(function () use ($facility, $bookings, $fault, $request) {
            // Closing for this fault means its repair has started; the facility reopens when it is fixed.
            if ($fault->status === 'open') {
                $fault->update(['status' => 'in_progress', 'assigned_to' => $request->user()->staff ? $request->user()->id : null]);
            }
            $facility->update(['status' => 'under_maintenance']);

            return $bookings->closeFacility($facility, "{$facility->name} was closed for repair.");
        });

        return back()->with('status', "{$facility->name} is closed. {$cancelled} future ".\Illuminate\Support\Str::plural('booking', $cancelled).' cancelled; they do not count as no-shows.');
    }

    public function resolve(Request $request, FaultReport $fault): RedirectResponse
    {
        abort_if($fault->status === 'resolved', 409);
        $data = $request->validate([
            'repair_note'  => ['nullable', 'string', 'max:500'],
            'repair_image' => Images::rule(),
        ]);
        // Store the photo first: a bad file stops here before anything changes.
        $photo = $request->hasFile('repair_image') ? Images::store($request->file('repair_image'), 'repairs', 'repair_image') : null;
        DB::transaction(function () use ($fault, $data, $photo) {
            $fault->update(['status' => 'resolved', 'resolved_at' => now(), 'repair_note' => $data['repair_note'] ?? null]);
            if ($photo) {
                $fault->repair_image_path = $photo;
                $fault->save();
            }
            // The reporter and everyone who said "Me too" hear about it, with what was done.
            $note = $fault->repair_note ? ' What was done: '.rtrim($fault->repair_note, '.').'.' : '';
            $people = $fault->supporters()->pluck('users.id')->push($fault->reported_by)->unique();
            Notify::users($people, 'Fault fixed', "The fault at {$fault->facility->name} is fixed.{$note} Thank you for reporting it.", 'faults.create', [], 'good');
            $stillOpen = FaultReport::where('facility_id', $fault->facility_id)->whereKeyNot($fault->id)->where('status', 'in_progress')->exists();
            if ($fault->facility->status === 'under_maintenance' && ! $stillOpen) {
                $fault->facility->update(['status' => 'available']);
            }
        });

        return back()->with('status', 'Marked fixed. '.$fault->facility->name.' is '.str_replace('_', ' ', $fault->facility->fresh()->status).'.');
    }
}
