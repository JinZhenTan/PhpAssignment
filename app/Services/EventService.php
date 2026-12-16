<?php

/*
 * Modules 5 and 6: Event Proposal and Approval, Registration, Attendance and Merit
 * Author: Tang Jun Ping (Member C)
 * Event rules in one place. Venue checks and requests go through Member B's
 * web services; committee checks go through Member A's getClubMembers.
 */

namespace App\Services;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Patterns\Observer\EventActivity;
use App\Support\Housekeeping;
use App\Support\Notify;
use App\Support\ServiceClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class EventService
{
    /** Minutes before the start when the door scanner opens. */
    public const DOOR_OPENS_MINUTES = 30;

    /**
     * Approved events that have ended become completed. Proposals nobody decided before the start,
     * and approved events whose venue was never confirmed, are closed with the reason, and their
     * venue requests leave the Facilities queue.
     */
    public function completeFinished(): void
    {
        Housekeeping::run('finished-events', function () {
            $stale = Event::with('venueBooking')->where('start_datetime', '<', now())
                ->where(fn ($q) => $q->where('status', 'pending')
                    ->orWhere(fn ($a) => $a->where('status', 'approved')->whereDoesntHave('venueBooking', fn ($b) => $b->whereIn('status', ['confirmed', 'checked_in']))))
                ->get();
            foreach ($stale as $event) {
                $event->status === 'pending'
                    ? $this->cancelEvent($event, 'Not decided before the event date.', 'rejected')
                    : $this->cancelEvent($event, 'The venue was never confirmed.');
            }
            Event::where('status', 'approved')->where('end_datetime', '<', now())->update(['status' => 'completed']);
        }, null);
    }

    /**
     * Calls off an event (or rejects a proposal) for a reason. The venue goes back to Facilities,
     * the Observer tells everyone holding a place or on the waitlist, their places are released,
     * and the committee hears about it unless they did it themselves.
     */
    public function cancelEvent(Event $event, string $reason, string $status = 'cancelled', bool $tellCommittee = true): array
    {
        if (! in_array($event->status, ['draft', 'pending', 'approved'], true)) {
            return [];
        }

        return DB::transaction(function () use ($event, $reason, $status, $tellCommittee) {
            $event->update(['status' => $status, 'rejection_reason' => $reason]);
            $venue = $event->venueBooking;
            if ($venue && in_array($venue->status, ['pending', 'confirmed'], true)) {
                $venue->cancelByStaff();
            }
            $outcomes = EventActivity::standard()->announce(EventActivity::EVENT_CANCELLED, $event);
            Registration::where('event_id', $event->id)->whereIn('status', ['registered', 'waitlisted'])->update(['status' => 'cancelled']);
            if ($tellCommittee) {
                Notify::committee($event->club, $status === 'rejected' ? "{$event->title} was not approved" : "{$event->title} is cancelled",
                    $reason, 'proposals.index', [], 'bad');
            }

            return $outcomes;
        });
    }

    /** Member A's getClubMembers: is this student the president or secretary of the club? */
    public function canPropose(User $user, int $clubId): bool
    {
        $res = ServiceClient::get("clubs/{$clubId}/members");
        if (! ServiceClient::ok($res) || $res['clubStatus'] !== 'approved') {
            return false;
        }

        return collect($res['members'])->contains(fn ($m) => $m['studentId'] === $user->id && in_array($m['position'], ['president', 'secretary'], true));
    }

    /** Member B's checkAvailability for the proposal form. */
    public function venueAvailability(int $facilityId, string $start, string $end): ?array
    {
        $res = ServiceClient::get("facilities/{$facilityId}/availability", ['startDateTime' => $start, 'endDateTime' => $end]);

        return ServiceClient::ok($res) ? $res : null;
    }

    /** Submit a draft: request the venue through Member B's createBooking, then wait for the advisor. */
    public function submit(Event $event, int $facilityId, User $by): void
    {
        if ($event->status !== 'draft') {
            throw new RuntimeException('Only a draft can be submitted.');
        }
        if ($event->start_datetime->isPast()) {
            throw new RuntimeException('The event date has passed. Change the date first.');
        }
        $res = ServiceClient::post('bookings', [
            'facilityId' => $facilityId, 'bookingType' => 'club', 'eventId' => $event->id, 'studentId' => $by->id,
            'startDateTime' => $event->start_datetime->format('Y-m-d H:i:s'), 'endDateTime' => $event->end_datetime->format('Y-m-d H:i:s'),
        ]);
        if (! ServiceClient::ok($res)) {
            throw new RuntimeException('The venue could not be requested: '.rtrim($res['message'] ?? 'the facilities service is not answering', '.').'.');
        }
        $event->update(['status' => 'pending', 'venue_booking_id' => $res['bookingId'], 'rejection_reason' => null]);
    }

    /** Member B's getBookingDetails: the venue booking as Facilities sees it. */
    public function venueBooking(Event $event): ?array
    {
        if (! $event->venue_booking_id) {
            return null;
        }
        $res = ServiceClient::get("bookings/{$event->venue_booking_id}");

        return ServiceClient::ok($res) ? $res : null;
    }

    /** Students can register only when the event is approved and the venue is confirmed. */
    public function registrationBlocker(Event $event, ?array $venue): ?string
    {
        return match (true) {
            $event->status !== 'approved'                => 'This event is not open for registration.',
            $event->start_datetime->isPast()             => 'Registration closed when the event started.',
            ! $venue                                     => 'The venue could not be confirmed right now. Try again shortly.',
            $venue['bookingStatus'] !== 'confirmed'      => 'The venue is not confirmed by Facilities yet.',
            default                                      => null,
        };
    }

    public function register(Event $event, User $student): Registration
    {
        return DB::transaction(function () use ($event, $student) {
            Event::whereKey($event->id)->lockForUpdate()->first(); // two students cannot take the last place together
            $existing = Registration::where('event_id', $event->id)->where('student_id', $student->id)->first();
            if ($existing && $existing->status !== 'cancelled') {
                throw new RuntimeException('You are already registered for this event.');
            }
            // A student can be at one event at a time, so a place at an overlapping event blocks this one.
            $clash = Registration::with('event')->where('student_id', $student->id)->whereIn('status', ['registered', 'waitlisted'])
                ->whereHas('event', fn ($q) => $q->where('status', 'approved')->whereKeyNot($event->id)
                    ->where('start_datetime', '<', $event->end_datetime)->where('end_datetime', '>', $event->start_datetime))
                ->first();
            if ($clash) {
                throw new RuntimeException("You already have a place at {$clash->event->title} at the same time ({$clash->event->start_datetime->format('D j M, H:i')} to {$clash->event->end_datetime->format('H:i')}). Cancel that place first.");
            }
            $full = Registration::where('event_id', $event->id)->where('status', 'registered')->count() >= $event->quota;
            $data = ['status' => $full ? 'waitlisted' : 'registered', 'registered_at' => now(), 'qr_token' => Str::random(40)];

            return $existing ? tap($existing)->update($data) : Registration::create($data + ['event_id' => $event->id, 'student_id' => $student->id]);
        });
    }

    public function cancelRegistration(Registration $registration): array
    {
        if ($registration->attendance) {
            throw new RuntimeException('Your attendance was already recorded.');
        }
        if ($registration->event->start_datetime->isPast()) {
            throw new RuntimeException('The event has started.');
        }
        $wasRegistered = $registration->status === 'registered';
        $registration->update(['status' => 'cancelled']);

        return $wasRegistered ? EventActivity::standard()->announce(EventActivity::REGISTRATION_CANCELLED, $registration) : [];
    }

    /** Door scan: record attendance once; observers award merit and log it. */
    public function recordAttendance(Registration $registration, User $scanner): array
    {
        $event = $registration->event;
        if ($registration->status !== 'registered') {
            throw new RuntimeException('This ticket is '.$registration->status.', not registered.');
        }
        if ($registration->attendance) {
            throw new RuntimeException('Already scanned at '.$registration->attendance->check_in_time->format('H:i').'.');
        }
        if (now()->lt($event->start_datetime->copy()->subMinutes(self::DOOR_OPENS_MINUTES)) || now()->gt($event->end_datetime)) {
            throw new RuntimeException('Scanning is open from '.$event->start_datetime->copy()->subMinutes(self::DOOR_OPENS_MINUTES)->format('j M H:i').' until the event ends.');
        }

        return DB::transaction(function () use ($registration, $scanner) {
            $attendance = Attendance::create(['registration_id' => $registration->id, 'check_in_time' => now(), 'scanned_by' => $scanner->id]);

            return EventActivity::standard()->announce(EventActivity::ATTENDANCE_RECORDED, $attendance);
        });
    }
}
