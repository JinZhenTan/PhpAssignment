<?php

/*
 * Module 4: Facility Booking
 * Author: Tan Jin Zhen (Member B)
 * Final state: no further actions are allowed.
 */

namespace App\Patterns\State;

class RejectedState extends AbstractBookingState
{
    public function name(): string
    {
        return 'rejected';
    }

    public function label(): string
    {
        return 'rejected';
    }
}
