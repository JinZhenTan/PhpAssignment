<?php

/*
 * Module 8: Equipment Loan and Return
 * Author: Ng Wei Hong (Member D)
 * Strategy pattern: how a piece of equipment is lent depends on whether it is
 * tracked by tag (rackets, balls) or counted (shuttlecock tubes, ping pong balls).
 * The loan service picks the strategy from equipment.is_tracked and never
 * branches on the type itself.
 */

namespace App\Patterns\Strategy;

use App\Models\Equipment;
use App\Models\EquipmentLoan;
use App\Models\LoanLine;

interface LoanPolicyStrategy
{
    /** How many can be lent right now. */
    public function available(Equipment $equipment): int;

    /** Does this equipment count toward the tracked-items limit per student? */
    public function countsTowardLimit(): bool;

    /** Must the student bring it back? */
    public function needsReturn(): bool;

    /** Hold the stock for a new request and create its loan lines. */
    public function reserve(EquipmentLoan $loan, Equipment $equipment, int $quantity): void;

    public function collect(LoanLine $line): void;

    /** Returns true when the return is an incident (damaged or lost). */
    public function receive(LoanLine $line, string $condition, ?string $note): bool;

    public function release(LoanLine $line): void;
}
