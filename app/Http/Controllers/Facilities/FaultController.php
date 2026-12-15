<?php

/*
 * Module 3: Facility Management and Fault Reporting
 * Author: Tan Jin Zhen (Member B)
 * Anyone reports a fault; facility staff start the repair, close the facility
 * (which cancels its future bookings) and mark it fixed (which reopens it).
 */

namespace App\Http\Controllers\Facilities;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\FaultReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FaultController extends Controller
{
    public function create(Request $request): View
    {
        return view('facilities.report-fault', [
            'facilities' => Facility::where('status', '!=', 'inactive')->orderBy('location')->orderBy('name')->get()->groupBy(fn ($f) => $f->venueName().' ('.$f->location.')'),
            'mine' => FaultReport::with('facility')->where('reported_by', $request->user()->id)->latest()->take(8)->get(),
            'preselect' => $request->integer('facility'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'facility_id' => ['required', 'exists:facilities,id'],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
            'priority'    => ['required', 'in:low,medium,high'],
        ], ['description.min' => 'Say where it is and what you saw (at least 10 characters).']);

        FaultReport::create($data + ['reported_by' => $request->user()->id, 'status' => 'open']);

        return back()->with('status', 'Report sent to Facilities Management.');
    }

    public function index(Request $request): View
    {
        $fixed = $request->query('tab') === 'fixed';

        return view('facilities.faults', [
            'fixed' => $fixed,
            'faults' => FaultReport::with(['facility', 'reporter', 'assignee.user'])
                ->when($fixed, fn ($q) => $q->where('status', 'resolved')->latest('resolved_at'), fn ($q) => $q->where('status', '!=', 'resolved')
                    ->orderByRaw("FIELD(priority, 'high', 'medium', 'low')")->oldest())
                ->paginate(15)->withQueryString(),
            'openCount' => FaultReport::where('status', '!=', 'resolved')->count(),
        ]);
    }

    public function startRepair(Request $request, FaultReport $fault): RedirectResponse
    {
        abort_unless($fault->status === 'open', 409);
        $fault->update(['status' => 'in_progress', 'assigned_to' => $request->user()->staff ? $request->user()->id : null]);

        return back()->with('status', 'Repair started for '.$fault->facility->name.'.');
    }

    public function closeFacility(FaultReport $fault): RedirectResponse
    {
        $facility = $fault->facility;
        $cancelled = DB::transaction(function () use ($facility) {
            $facility->update(['status' => 'under_maintenance']);
            // A closed hall also closes the courts inside it.
            $ids = array_merge([$facility->id], $facility->children()->pluck('id')->all());
            $future = Booking::with('event')->whereIn('facility_id', $ids)->whereIn('status', ['pending', 'confirmed'])->where('start_datetime', '>', now())->get();
            $future->each(fn ($b) => $b->cancelByStaff());
            $future->pluck('event')->filter(fn ($e) => $e && in_array($e->status, ['pending', 'approved'], true))
                ->each(fn ($e) => $e->update(['status' => 'cancelled', 'rejection_reason' => "{$facility->name} was closed for repair."]));

            return $future->count();
        });

        return back()->with('status', "{$facility->name} is closed. {$cancelled} future booking(s) cancelled; they do not count as no-shows.");
    }

    public function resolve(FaultReport $fault): RedirectResponse
    {
        abort_if($fault->status === 'resolved', 409);
        DB::transaction(function () use ($fault) {
            $fault->update(['status' => 'resolved', 'resolved_at' => now()]);
            $stillOpen = FaultReport::where('facility_id', $fault->facility_id)->where('status', 'in_progress')->exists();
            if ($fault->facility->status === 'under_maintenance' && ! $stillOpen) {
                $fault->facility->update(['status' => 'available']);
            }
        });

        return back()->with('status', 'Marked fixed. '.$fault->facility->name.' is '.str_replace('_', ' ', $fault->facility->fresh()->status).'.');
    }
}
