<?php

/*
 * Module 4: Facility Booking
 * Author: Tan Jin Zhen (Member B)
 * Final state: no further actions are allowed.
 */

namespace App\Patterns\State;

class CheckedInState extends AbstractBookingState
{
    public function name(): string
    {
        return 'checked_in';
    }

    public function label(): string
    {
        return 'checked in';
    }
}
