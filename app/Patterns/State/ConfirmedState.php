<?php

/*
 * Module 4: Facility Booking
 * Author: Tan Jin Zhen (Member B)
 * A booking that holds the slot. The student checks in inside the window
 * around the start time, cancels early enough, or becomes a no-show.
 */

namespace App\Patterns\State;

use App\Models\Booking;
use App\Support\CampusSettings;

class ConfirmedState extends AbstractBookingState
{
    public function name(): string
    {
        return 'confirmed';
    }

    public function allowedActions(): array
    {
        return ['cancel', 'checkIn', 'markNoShow'];
    }

    public function cancel(Booking $booking): void
    {
        $limit = CampusSettings::rule('cancel_before_minutes');
        if ($booking->booking_type === 'personal' && now()->gt($booking->start_datetime->copy()->subMinutes($limit))) {
            throw new InvalidBookingTransition("Bookings can be cancelled up to {$limit} minutes before the start.");
        }
        $this->moveTo($booking, 'cancelled');
    }

    /** Staff may cancel at any time before the booking is used; it does not count against the student. */
    public function cancelByStaff(Booking $booking): void
    {
        $this->moveTo($booking, 'cancelled');
    }

    public function checkIn(Booking $booking): void
    {
        $window = CampusSettings::rule('checkin_window_minutes');
        $opens = $booking->start_datetime->copy()->subMinutes($window);
        $closes = $booking->start_datetime->copy()->addMinutes($window);
        if (now()->lt($opens) || now()->gt($closes)) {
            throw new InvalidBookingTransition('Check-in is open from '.$opens->format('H:i').' to '.$closes->format('H:i').' on '.$opens->format('j M').'.');
        }
        $this->moveTo($booking, 'checked_in', ['checked_in_at' => now()]);
    }

    public function markNoShow(Booking $booking): void
    {
        $closes = $booking->start_datetime->copy()->addMinutes(CampusSettings::rule('checkin_window_minutes'));
        if (now()->lte($closes)) {
            throw new InvalidBookingTransition('The check-in window has not closed yet.');
        }
        $this->moveTo($booking, 'no_show');
    }
}
