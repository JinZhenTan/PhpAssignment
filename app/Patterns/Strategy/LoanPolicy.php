<?php

/*
 * Module 8: Equipment Loan and Return
 * Author: Ng Wei Hong (Member D)
 * Context helper that selects the strategy from the equipment's is_tracked flag.
 */

namespace App\Patterns\Strategy;

use App\Models\Equipment;

class LoanPolicy
{
    public static function for(Equipment $equipment): LoanPolicyStrategy
    {
        return $equipment->is_tracked ? new TrackedItemStrategy() : new ConsumableStrategy();
    }
}
