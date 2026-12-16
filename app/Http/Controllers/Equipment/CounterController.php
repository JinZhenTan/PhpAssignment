<?php

/*
 * Module 8: Equipment Loan and Return
 * Author: Ng Wei Hong (Member D)
 * Equipment counter: hand over requested items and record returns with their condition.
 */

namespace App\Http\Controllers\Equipment;

use App\Http\Controllers\Controller;
use App\Models\EquipmentLoan;
use App\Models\LoanLine;
use App\Services\LoanService;
use Illuminate\Http\RedirectResponse;
use App\Support\ListSort;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CounterController extends Controller
{
    public function __construct(private LoanService $loans) {}

    public function index(Request $request): View
    {
        $this->loans->sweepOverdue();
        $tab = in_array($request->query('tab'), ['out', 'overdue'], true) ? $request->query('tab') : 'collect';
        $code = trim((string) $request->query('code'));
        $statuses = ['collect' => ['requested'], 'out' => ['collected'], 'overdue' => ['overdue']][$tab];

        $loans = EquipmentLoan::with('student.user', 'lines.equipment', 'lines.item')
            ->when($code !== '', fn ($q) => preg_match('/^LN-(\d+)$/i', $code, $m)
                ? $q->whereKey((int) $m[1])
                : $q->whereHas('student', fn ($s) => $s->where('student_no', strtoupper($code))))
            ->when($code === '', fn ($q) => $q->whereIn('status', $statuses))
            ->when($code !== '', fn ($q) => $q->whereIn('status', ['requested', 'collected', 'overdue']))
            ->get();
        $sort = ListSort::from($request, ['due' => ['Due back', 'date'], 'student' => ['Student', 'text'], 'loan' => ['Loan', 'number']], 'due', 'asc');
        $loans = $sort->collection($loans, [
            'due'     => fn ($l) => $l->due_at->timestamp,
            'student' => fn ($l) => $l->student->user->name,
            'loan'    => fn ($l) => $l->id,
        ]);

        $counts = EquipmentLoan::selectRaw('status, COUNT(*) n')->whereIn('status', ['requested', 'collected', 'overdue'])->groupBy('status')->pluck('n', 'status');

        return view('equipment.counter', compact('tab', 'code', 'loans', 'counts', 'sort'));
    }

    public function collect(Request $request, EquipmentLoan $loan): RedirectResponse
    {
        try {
            $this->loans->collect($loan->load('lines.equipment', 'lines.item'), $request->user());
        } catch (\RuntimeException $e) {
            return back()->withErrors(['loan' => $e->getMessage()]);
        }

        return back()->with('status', 'Handed over to '.$loan->student->user->name.'. Due back '.$loan->due_at->format('D H:i').'.');
    }

    public function receive(Request $request, LoanLine $line): RedirectResponse
    {
        $data = $request->validate([
            'condition' => ['required', 'in:good,damaged,lost'],
            'note'      => ['nullable', 'required_unless:condition,good', 'string', 'max:255'],
        ], ['note.required_unless' => 'Describe the damage or loss.']);
        try {
            $messages = $this->loans->receive($line->load('loan', 'equipment', 'item'), $data['condition'], $data['note'] ?? null);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['loan' => $e->getMessage()]);
        }

        return back()->with('status', trim(($line->item?->item_code ?? $line->equipment->name).' returned as '.$data['condition'].'. '.implode(' ', $messages)));
    }
}
