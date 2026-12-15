<?php

/*
 * Modules 7 and 8: Equipment Inventory, Loan and Return
 * Author: Ng Wei Hong (Member D)
 * Loan rules in one place. The Strategy (LoanPolicy::for) handles each line;
 * bans go through Member A's services; a linked booking is verified with
 * Member B's getBookingDetails.
 */

namespace App\Services;

use App\Models\Equipment;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\LoanLine;
use App\Models\User;
use App\Patterns\Strategy\LoanPolicy;
use App\Support\CampusSettings;
use App\Support\Housekeeping;
use App\Support\Notify;
use App\Support\ServiceClient;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LoanService
{
    /** Tracked items the student holds or has requested right now. */
    public function trackedInUse(int $studentId): int
    {
        return LoanLine::whereNotNull('item_id')->whereNull('return_condition')
            ->whereHas('loan', fn ($q) => $q->where('student_id', $studentId)->whereIn('status', ['requested', 'collected', 'overdue']))->count();
    }

    /** Late returns plus damaged or lost items in the incident period. */
    public function incidents(int $studentId): int
    {
        $since = now()->subDays(CampusSettings::rule('noshow_period_days'));
        $late = EquipmentLoan::where('student_id', $studentId)->where('status', 'returned')->where('returned_at', '>=', $since)
            ->whereColumn('returned_at', '>', 'due_at')->count();
        $bad = LoanLine::whereIn('return_condition', ['damaged', 'lost'])->where('updated_at', '>=', $since)
            ->whereHas('loan', fn ($q) => $q->where('student_id', $studentId))->count();

        return $late + $bad;
    }

    /** Member A's checkUserRestriction: null when allowed, else the reason. */
    public function borrowingBlock(User $student): ?string
    {
        $res = ServiceClient::get("users/{$student->id}/restrictions", ['type' => 'borrowing_ban']);
        if (! ServiceClient::ok($res)) {
            return 'The ban check service is not answering. Try again shortly.';
        }

        return $res['restricted'] ? 'Borrowing is stopped until '.Carbon::parse($res['endDate'])->format('j M').': '.$res['reason'] : null;
    }

    /**
     * Member B's getBookingDetails: the student's own confirmed booking, today and not over yet.
     * A booking later in the week cannot be linked, or the items would stay out until it ends.
     */
    public function verifyBooking(int $bookingId, User $student): array
    {
        $res = ServiceClient::get("bookings/{$bookingId}");
        if (! ServiceClient::ok($res) || $res['studentId'] !== $student->id || $res['bookingStatus'] !== 'confirmed'
            || Carbon::parse($res['endDateTime'])->isPast()) {
            throw new RuntimeException('That booking is not one of your confirmed upcoming bookings.');
        }
        if (! Carbon::parse($res['startDateTime'])->isToday()) {
            throw new RuntimeException('Equipment can be linked to a booking on the day of the booking only. Request it on '.Carbon::parse($res['startDateTime'])->format('j M').'.');
        }

        return $res;
    }

    /** @param array<int,int> $wanted equipment id => quantity */
    public function request(User $student, array $wanted, ?int $bookingId): EquipmentLoan
    {
        $wanted = array_filter($wanted, fn ($q) => $q > 0);
        if (! $wanted) {
            throw new RuntimeException('Choose at least one item.');
        }
        if ($block = $this->borrowingBlock($student)) {
            throw new RuntimeException($block);
        }
        $booking = $bookingId ? $this->verifyBooking($bookingId, $student) : null;
        $equipment = Equipment::whereIn('id', array_keys($wanted))->get()->keyBy('id');

        $tracked = 0;
        foreach ($wanted as $id => $qty) {
            $eq = $equipment[$id] ?? throw new RuntimeException('Unknown equipment.');
            if ($qty > $eq->max_per_loan) {
                throw new RuntimeException("Up to {$eq->max_per_loan} {$eq->name} per loan.");
            }
            $tracked += LoanPolicy::for($eq)->countsTowardLimit() ? $qty : 0;
        }
        $limit = CampusSettings::rule('loan_max_tracked_items');
        if ($tracked + $this->trackedInUse($student->id) > $limit) {
            throw new RuntimeException("Up to {$limit} tagged items at a time, including ones you already have.");
        }

        // Due back at the end of the linked booking, otherwise at the return time today.
        $due = $booking ? Carbon::parse($booking['endDateTime']) : today()->setTimeFromTimeString(CampusSettings::rule('loan_return_time'));
        if ($due->isPast()) {
            throw new RuntimeException('The counter has closed for today. Request tomorrow.');
        }

        return DB::transaction(function () use ($student, $wanted, $equipment, $bookingId, $due) {
            $loan = EquipmentLoan::create(['student_id' => $student->id, 'booking_id' => $bookingId, 'status' => 'requested', 'requested_at' => now(), 'due_at' => $due]);
            foreach ($wanted as $id => $qty) {
                LoanPolicy::for($equipment[$id])->reserve($loan, $equipment[$id], (int) $qty);
            }

            return $loan;
        });
    }

    public function cancel(EquipmentLoan $loan): void
    {
        if ($loan->status !== 'requested') {
            throw new RuntimeException('Only a request that has not been collected can be cancelled.');
        }
        DB::transaction(function () use ($loan) {
            $loan->lines->each(fn ($l) => LoanPolicy::for($l->equipment)->release($l));
            $loan->update(['status' => 'cancelled']);
        });
    }

    public function collect(EquipmentLoan $loan, User $staff): void
    {
        if ($loan->status !== 'requested') {
            throw new RuntimeException('This loan is '.$loan->status.'.');
        }
        if ($loan->due_at->isPast()) {
            throw new RuntimeException('This request expired at '.$loan->due_at->format('j M H:i').'. The student needs to request again.');
        }
        DB::transaction(function () use ($loan, $staff) {
            $loan->lines->each(fn ($l) => LoanPolicy::for($l->equipment)->collect($l));
            $mustReturn = $loan->lines->contains(fn ($l) => LoanPolicy::for($l->equipment)->needsReturn());
            $loan->update(['status' => $mustReturn ? 'collected' : 'returned', 'collected_at' => now(), 'returned_at' => $mustReturn ? null : now(), 'handled_by' => $staff->staff ? $staff->id : null]);
        });
    }

    /** Record the condition of one returned line; closes the loan when everything is back. */
    public function receive(LoanLine $line, string $condition, ?string $note): array
    {
        $loan = $line->loan;
        if (! in_array($loan->status, ['collected', 'overdue'], true) || $line->return_condition) {
            throw new RuntimeException('This item is not out on loan.');
        }

        return DB::transaction(function () use ($line, $loan, $condition, $note) {
            $incident = LoanPolicy::for($line->equipment)->receive($line, $condition, $note);
            $outstanding = $loan->lines()->whereNotNull('item_id')->whereNull('return_condition')->exists();
            $messages = [];
            if (! $outstanding) {
                $loan->update(['status' => 'returned', 'returned_at' => now()]);
                if (now()->gt($loan->due_at)) {
                    $incident = true;
                    $messages[] = 'This return is late.';
                }
            }
            if ($incident) {
                $count = $this->incidents($loan->student_id);
                $limit = CampusSettings::rule('loan_incident_limit');
                $messages[] = "It counts as {$count} of {$limit} incidents.";
                if ($count >= $limit) {
                    $res = ServiceClient::post('restrictions', ['userId' => $loan->student_id, 'type' => 'borrowing_ban',
                        'reason' => "Automatic: {$count} late or damaged returns within ".CampusSettings::rule('noshow_period_days').' days']);
                    $messages[] = ServiceClient::ok($res) ? 'Borrowing is now stopped for '.CampusSettings::rule('borrowing_ban_days').' days.' : ($res['message'] ?? '');
                }
            }

            return $messages;
        });
    }

    /**
     * Collected loans past their due time become overdue, and so do their items.
     * Requests nobody collected before the due time expire, so the items go back on the shelf.
     */
    public function sweepOverdue(): int
    {
        return Housekeeping::run('overdue-loans', function (): int {
            EquipmentLoan::with('lines.equipment')->where('status', 'requested')->where('due_at', '<', now())->get()
                ->each(function ($loan) {
                    $this->cancel($loan);
                    Notify::user($loan->student_id, 'Equipment request expired', 'Your equipment request was not collected in time, so it was cancelled and the items went back on the shelf.', 'loans.mine', [], 'bad');
                });

            $late = EquipmentLoan::with('lines.equipment')->where('status', 'collected')->where('due_at', '<', now())->get();
            foreach ($late as $loan) {
                $loan->update(['status' => 'overdue']);
                Notify::user($loan->student_id, 'Equipment overdue',
                    'Return '.$loan->lines->map(fn ($l) => $l->equipment->name)->unique()->join(', ').' to the counter now. Late returns count as incidents.', 'loans.mine', [], 'bad');
                EquipmentItem::whereIn('id', $loan->lines()->whereNull('return_condition')->whereNotNull('item_id')->pluck('item_id'))->update(['status' => 'overdue']);
            }

            return $late->count();
        });
    }
}
