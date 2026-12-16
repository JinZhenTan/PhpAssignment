<?php

/*
 * Module 8: Equipment Loan and Return
 * Author: Ng Wei Hong (Member D)
 * Student side: request equipment (optionally for a booking), my loans, cancel a request.
 */

namespace App\Http\Controllers\Equipment;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Equipment;
use App\Models\EquipmentLoan;
use App\Patterns\Strategy\LoanPolicy;
use App\Services\LoanService;
use App\Support\CampusSettings;
use App\Support\ListSort;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function __construct(private LoanService $loans) {}

    public function create(Request $request): View
    {
        $me = $request->user();
        $all = Equipment::orderBy('category')->orderBy('name')->get();
        $categories = $all->pluck('category')->unique()->mapWithKeys(fn ($c) => [$c => CampusSettings::get("equipment_categories.{$c}", $c)])->all();
        $category = array_key_exists((string) $request->query('category'), $categories) ? $request->query('category') : null;
        $search = trim((string) $request->query('q', ''));
        $inStock = $request->query('stock') === 'yes';
        $equipment = $all->when($category, fn ($c) => $c->where('category', $category))
            ->when($search !== '', fn ($c) => $c->filter(fn ($e) => str_contains(mb_strtolower($e->name), mb_strtolower($search))))
            ->each(fn ($e) => $e->availableNow = LoanPolicy::for($e)->available($e))
            ->when($inStock, fn ($c) => $c->filter(fn ($e) => $e->availableNow > 0));

        return view('equipment.borrow', [
            'categories' => $categories,
            'category' => $category,
            'search' => $search,
            'inStock' => $inStock,
            'equipment' => $equipment->groupBy(fn ($e) => $categories[$e->category]),
            'bookings' => Booking::with('facility')->where('student_id', $me->id)->where('status', 'confirmed')->where('end_datetime', '>', now())
                ->whereDate('start_datetime', today())->orderBy('start_datetime')->get(),
            'inUse' => $this->loans->trackedInUse($me->id),
            'limit' => CampusSettings::rule('loan_max_tracked_items'),
            'block' => $this->loans->borrowingBlock($me),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'qty'        => ['required', 'array'],
            'qty.*'      => ['nullable', 'integer', 'between:0,20'],
            'booking_id' => ['nullable', 'integer'],
        ]);
        try {
            $this->loans->request($request->user(), array_map('intval', $data['qty']), $data['booking_id'] ?? null);
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['loan' => $e->getMessage()]);
        }

        return redirect()->route('loans.mine')->with('status', 'Request sent. Collect it at the '.CampusSettings::get('equipment_counter').' with your loan code.');
    }

    public function mine(Request $request): View
    {
        $this->loans->sweepOverdue();
        $me = $request->user()->id;
        $history = $request->query('tab') === 'history';

        $sort = ListSort::from($request, ['due' => ['Due back', 'date'], 'loan' => ['Loan', 'number'], 'status' => ['Status', 'text']],
            'due', $history ? 'desc' : 'asc');
        $status = in_array($request->query('status'), ['returned', 'cancelled'], true) ? $request->query('status') : null;
        $loans = EquipmentLoan::with('lines.equipment', 'lines.item', 'booking.facility')->where('student_id', $me)
            ->when($history, fn ($q) => $q->whereIn('status', $status ? [$status] : ['returned', 'cancelled']), fn ($q) => $q->whereIn('status', ['requested', 'collected', 'overdue']));

        return view('equipment.my-loans', [
            'history' => $history,
            'sort' => $sort,
            'status' => $status,
            'loans' => $sort->apply($loans, ['due' => 'due_at', 'loan' => 'id', 'status' => 'status'])->paginate(15)->withQueryString(),
            'currentCount' => EquipmentLoan::where('student_id', $me)->whereIn('status', ['requested', 'collected', 'overdue'])->count(),
            'incidents' => $this->loans->incidents($me),
            'block' => $this->loans->borrowingBlock($request->user()),
        ]);
    }

    public function cancel(Request $request, EquipmentLoan $loan): RedirectResponse
    {
        abort_unless($loan->student_id === $request->user()->id, 404);
        try {
            $this->loans->cancel($loan);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['loan' => $e->getMessage()]);
        }

        return back()->with('status', 'Request cancelled. The items are free for others.');
    }
}
