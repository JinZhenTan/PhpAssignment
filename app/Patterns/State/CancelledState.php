<?php

/*
 * Module 4: Facility Booking
 * Author: Tan Jin Zhen (Member B)
 * Final state: no further actions are allowed.
 */

namespace App\Patterns\State;

class CancelledState extends AbstractBookingState
{
    public function name(): string
    {
        return 'cancelled';
    }

    public function label(): string
    {
        return 'cancelled';
    }
}
