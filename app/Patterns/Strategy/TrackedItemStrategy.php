<?php

/*
 * Module 8: Equipment Loan and Return
 * Author: Ng Wei Hong (Member D)
 * Tracked equipment: one loan line per tagged item, items move
 * available -> reserved -> on_loan -> available / damaged / lost.
 */

namespace App\Patterns\Strategy;

use App\Models\Equipment;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\LoanLine;
use RuntimeException;

class TrackedItemStrategy implements LoanPolicyStrategy
{
    public function available(Equipment $equipment): int
    {
        return $equipment->items()->where('status', 'available')->count();
    }

    public function countsTowardLimit(): bool
    {
        return true;
    }

    public function needsReturn(): bool
    {
        return true;
    }

    public function reserve(EquipmentLoan $loan, Equipment $equipment, int $quantity): void
    {
        $items = EquipmentItem::where('equipment_id', $equipment->id)->where('status', 'available')
            ->orderBy('item_code')->lockForUpdate()->take($quantity)->get();
        if ($items->count() < $quantity) {
            throw new RuntimeException("Only {$items->count()} {$equipment->name} available.");
        }
        foreach ($items as $item) {
            $item->update(['status' => 'reserved']);
            LoanLine::create(['loan_id' => $loan->id, 'equipment_id' => $equipment->id, 'item_id' => $item->id, 'quantity' => 1]);
        }
    }

    public function collect(LoanLine $line): void
    {
        $line->item->update(['status' => 'on_loan']);
    }

    public function receive(LoanLine $line, string $condition, ?string $note): bool
    {
        $line->update(['return_condition' => $condition]);
        $line->item->update([
            'status' => ['good' => 'available', 'damaged' => 'damaged', 'lost' => 'lost'][$condition],
            'condition_note' => $condition === 'good' ? $line->item->condition_note : $note,
        ]);

        return $condition !== 'good';
    }

    public function release(LoanLine $line): void
    {
        $line->item?->update(['status' => 'available']);
    }
}
