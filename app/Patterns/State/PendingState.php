<?php

/*
 * Module 4: Facility Booking
 * Author: Tan Jin Zhen (Member B)
 * A club venue request waiting for facility staff.
 */

namespace App\Patterns\State;

use App\Models\Booking;
use Illuminate\Support\Str;

class PendingState extends AbstractBookingState
{
    public function name(): string
    {
        return 'pending';
    }

    public function allowedActions(): array
    {
        return ['approve', 'reject', 'cancel'];
    }

    public function approve(Booking $booking, int $staffId): void
    {
        $this->moveTo($booking, 'confirmed', ['approved_by' => $staffId, 'qr_token' => $booking->qr_token ?? Str::random(40)]);
    }

    public function reject(Booking $booking, int $staffId): void
    {
        $this->moveTo($booking, 'rejected', ['approved_by' => $staffId]);
    }

    public function cancel(Booking $booking): void
    {
        $this->moveTo($booking, 'cancelled');
    }

    public function cancelByStaff(Booking $booking): void
    {
        $this->moveTo($booking, 'cancelled');
    }
}
