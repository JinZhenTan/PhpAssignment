<?php

/*
 * Module 8: Equipment Loan and Return
 * Author: Ng Wei Hong (Member D)
 * Consumables: one line with a quantity, stock is deducted when requested
 * and given back only if the request is cancelled. Nothing is returned.
 */

namespace App\Patterns\Strategy;

use App\Models\Equipment;
use App\Models\EquipmentLoan;
use App\Models\LoanLine;
use RuntimeException;

class ConsumableStrategy implements LoanPolicyStrategy
{
    public function available(Equipment $equipment): int
    {
        return (int) $equipment->stock_quantity;
    }

    public function countsTowardLimit(): bool
    {
        return false;
    }

    public function needsReturn(): bool
    {
        return false;
    }

    public function reserve(EquipmentLoan $loan, Equipment $equipment, int $quantity): void
    {
        $fresh = Equipment::whereKey($equipment->id)->lockForUpdate()->first();
        if ($fresh->stock_quantity < $quantity) {
            throw new RuntimeException("Only {$fresh->stock_quantity} {$equipment->name} left.");
        }
        $fresh->decrement('stock_quantity', $quantity);
        LoanLine::create(['loan_id' => $loan->id, 'equipment_id' => $equipment->id, 'quantity' => $quantity]);
    }

    public function collect(LoanLine $line): void
    {
        // Handed over and used up: nothing to track.
    }

    public function receive(LoanLine $line, string $condition, ?string $note): bool
    {
        return false;
    }

    public function release(LoanLine $line): void
    {
        $line->equipment->increment('stock_quantity', $line->quantity);
    }
}
