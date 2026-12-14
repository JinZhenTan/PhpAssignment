<?php

/*
 * Modules 7 and 8: Equipment Inventory and Status; Equipment Loan and Return
 * Author: Ng Wei Hong (Member D)
 *
 * Story: Facilities stocks the Dewan equipment counter. Students borrow up to 2
 * tracked items, due back by 22:00 the same day. Hafiz Ismail returned late twice
 * and has a basketball overdue: the third incident created a 7-day borrowing ban.
 */

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\LoanLine;
use App\Models\Restriction;
use Carbon\Carbon;
use Database\Seeders\Concerns\SeedsStory;
use Illuminate\Database\Seeder;

class EquipmentAndLoansSeeder extends Seeder
{
    use SeedsStory;

    public function run(): void
    {
        $racket = $this->tracked('Badminton racket', 'badminton', 'BR', 16);
        $ball = $this->tracked('Basketball', 'basketball', 'BB', 6);
        $this->tracked('Netball', 'netball', 'NB', 4);
        $paddle = $this->tracked('Table tennis paddle', 'ping_pong', 'TT', 8);
        $this->tracked('Portable PA speaker', 'events_av', 'PA', 2);
        $tubes = $this->consumable('Shuttlecock tube', 'badminton', 40, 1);
        $this->consumable('Table tennis balls (pack of 6)', 'ping_pong', 25, 1);

        EquipmentItem::where('item_code', 'BR-009')->update(['status' => 'damaged', 'condition_note' => 'Frame cracked']);

        $siti = $this->user('siti.nurhaliza')->id;

        // Past loans returned in good condition.
        $this->loan('farah.aziz', [[$racket, 'BR-003']], $this->daysAgo(12, '17:50'), 'returned', $this->daysAgo(12, '20:05'), 'good', $siti);
        $this->loan('lim.weijie', [[$paddle, 'TT-002'], [$paddle, 'TT-005']], $this->daysAgo(6, '14:55'), 'returned', $this->daysAgo(6, '17:10'), 'good', $siti);
        $this->loan('chong.kaixuan', [[$ball, 'BB-001']], $this->daysAgo(9, '16:50'), 'returned', $this->daysAgo(9, '19:00'), 'good', $siti);

        // Hafiz Ismail: two late returns, then a basketball not returned at all.
        $this->loan('hafiz.ismail', [[$ball, 'BB-004']], $this->daysAgo(20, '16:00'), 'returned', $this->daysAgo(19, '10:30'), 'good', $siti);
        $this->loan('hafiz.ismail', [[$racket, 'BR-011']], $this->daysAgo(9, '18:00'), 'returned', $this->daysAgo(8, '09:15'), 'good', $siti);
        $this->loan('hafiz.ismail', [[$ball, 'BB-002']], $this->daysAgo(1, '16:40'), 'overdue', null, null, $siti);
        $this->at(Restriction::create([
            'user_id' => $this->user('hafiz.ismail')->id, 'type' => 'borrowing_ban',
            'reason' => 'Automatic: 3 late or missing returns within 30 days', 'start_date' => now()->toDateString(),
            'end_date' => $this->daysAhead(7)->toDateString(), 'status' => 'active',
        ]), now()->setTimeFromTimeString('00:05'));

        // A racket damaged on return earlier this month (counts against the borrower).
        $this->loan('arjun.nair', [[$racket, 'BR-009']], $this->daysAgo(5, '19:00'), 'returned', $this->daysAgo(5, '20:40'), 'damaged', $siti);

        // Aiman has 2 rackets out today, plus a shuttlecock tube (consumable, not returned).
        $this->loan('aiman.rahman', [[$racket, 'BR-014'], [$racket, 'BR-015'], [$tubes, null]], now()->setTimeFromTimeString('09:58'), 'collected', null, null, $siti);

        // A request waiting to be collected.
        $this->loan('tan.meiling', [[$racket, 'BR-006']], now()->setTimeFromTimeString('08:30'), 'requested', null, null, null);
    }

    private function tracked(string $name, string $cat, string $prefix, int $count): Equipment
    {
        $eq = $this->at(Equipment::create(['name' => $name, 'category' => $cat, 'is_tracked' => true, 'stock_quantity' => $count, 'max_per_loan' => 2]), $this->daysAgo(670));
        for ($i = 1; $i <= $count; $i++) {
            EquipmentItem::create(['equipment_id' => $eq->id, 'item_code' => sprintf('%s-%03d', $prefix, $i), 'status' => 'available']);
        }

        return $eq;
    }

    private function consumable(string $name, string $cat, int $stock, int $max): Equipment
    {
        return $this->at(Equipment::create(['name' => $name, 'category' => $cat, 'is_tracked' => false, 'stock_quantity' => $stock, 'max_per_loan' => $max]), $this->daysAgo(670));
    }

    /** @param array<int, array{0: Equipment, 1: ?string}> $lines */
    private function loan(string $mail, array $lines, Carbon $collected, string $status, ?Carbon $returned, ?string $condition, ?int $staffId): void
    {
        $due = $collected->copy()->setTimeFromTimeString('22:00');
        $loan = EquipmentLoan::create([
            'student_id' => $this->user($mail)->id, 'status' => $status,
            'requested_at' => $collected->copy()->subMinutes(10), 'collected_at' => $status === 'requested' ? null : $collected,
            'due_at' => $due, 'returned_at' => $returned, 'handled_by' => $staffId,
        ]);
        $this->at($loan, $collected->copy()->subMinutes(10));

        foreach ($lines as [$equipment, $code]) {
            $item = $code ? EquipmentItem::where('item_code', $code)->first() : null;
            LoanLine::create(['loan_id' => $loan->id, 'equipment_id' => $equipment->id, 'item_id' => $item?->id,
                'quantity' => 1, 'return_condition' => $item ? $condition : null]);

            if (! $item) {
                $equipment->decrement('stock_quantity');   // consumable: deducted, never returned
                continue;
            }
            $itemStatus = match ($status) {
                'collected' => 'on_loan',
                'overdue' => 'overdue',
                'requested' => 'reserved',
                default => $condition === 'damaged' ? 'damaged' : 'available',
            };
            $item->update(['status' => $itemStatus] + ($condition === 'damaged' ? ['condition_note' => 'Frame cracked'] : []));
        }
    }
}
