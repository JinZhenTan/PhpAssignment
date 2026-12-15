<?php

/*
 * Module 4: Facility Booking
 * Author: Tan Jin Zhen (Member B)
 * Default behaviour: every action is refused. Concrete states override only
 * the actions they allow, so a forbidden change can never happen by accident.
 */

namespace App\Patterns\State;

use App\Models\Booking;

abstract class AbstractBookingState implements BookingState
{
    public function label(): string
    {
        return str_replace('_', ' ', $this->name());
    }

    public function allowedActions(): array
    {
        return [];
    }

    public function approve(Booking $booking, int $staffId): void
    {
        throw InvalidBookingTransition::make('approved', $this);
    }

    public function reject(Booking $booking, int $staffId): void
    {
        throw InvalidBookingTransition::make('rejected', $this);
    }

    public function cancel(Booking $booking): void
    {
        throw InvalidBookingTransition::make('cancelled', $this);
    }

    public function cancelByStaff(Booking $booking): void
    {
        throw InvalidBookingTransition::make('cancelled', $this);
    }

    public function checkIn(Booking $booking): void
    {
        throw InvalidBookingTransition::make('checked in', $this);
    }

    public function markNoShow(Booking $booking): void
    {
        throw InvalidBookingTransition::make('marked as a no-show', $this);
    }

    protected function moveTo(Booking $booking, string $status, array $extra = []): void
    {
        $booking->forceFill(['status' => $status] + $extra)->save();
    }
}
