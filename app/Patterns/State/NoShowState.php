<?php

/*
 * Module 4: Facility Booking
 * Author: Tan Jin Zhen (Member B)
 * Final state: no further actions are allowed.
 */

namespace App\Patterns\State;

class NoShowState extends AbstractBookingState
{
    public function name(): string
    {
        return 'no_show';
    }

    public function label(): string
    {
        return 'a no-show';
    }
}
