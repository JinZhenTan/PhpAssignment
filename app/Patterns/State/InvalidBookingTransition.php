<?php

/*
 * Module 4: Facility Booking
 * Author: Tan Jin Zhen (Member B)
 */

namespace App\Patterns\State;

use RuntimeException;

class InvalidBookingTransition extends RuntimeException
{
    public static function make(string $action, BookingState $state): self
    {
        return new self("A booking that is {$state->label()} cannot be {$action}.");
    }
}
