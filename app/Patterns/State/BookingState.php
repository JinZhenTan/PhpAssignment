<?php

/*
 * Module 4: Facility Booking
 * Author: Tan Jin Zhen (Member B)
 * State pattern: each booking status is a class that decides which actions
 * are allowed from it and which status comes next.
 *
 *   pending --approve--> confirmed --checkIn--> checked_in
 *      |                    |  \--markNoShow--> no_show
 *      |--reject--> rejected \--cancel--> cancelled
 *      \--cancel--> cancelled
 */

namespace App\Patterns\State;

use App\Models\Booking;

interface BookingState
{
    public function name(): string;

    public function label(): string;

    /** Actions a person could take from this state, used to show the right buttons. */
    public function allowedActions(): array;

    public function approve(Booking $booking, int $staffId): void;

    public function reject(Booking $booking, int $staffId): void;

    public function cancel(Booking $booking): void;

    /** Cancellation by facility staff (facility closed, venue given to a club): no student time limit. */
    public function cancelByStaff(Booking $booking): void;

    public function checkIn(Booking $booking): void;

    public function markNoShow(Booking $booking): void;
}
