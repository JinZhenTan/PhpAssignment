<?php

/*
 * Module 6: Event Registration, Attendance and Merit
 * Author: Tang Jun Ping (Member C)
 * Observer pattern, subject side. Registration, attendance and cancellation changes
 * are announced here; observers react without the controllers knowing about them.
 */

namespace App\Patterns\Observer;

use App\Models\Registration;
use SplObjectStorage;
use SplObserver;
use SplSubject;

class EventActivity implements SplSubject
{
    public const ATTENDANCE_RECORDED = 'attendance.recorded';
    public const REGISTRATION_CANCELLED = 'registration.cancelled';
    public const EVENT_CANCELLED = 'event.cancelled';

    private SplObjectStorage $observers;

    public string $what = '';

    /** The Attendance, Registration or Event the announcement is about. */
    public mixed $subject = null;

    /** Set by WaitlistPromotionObserver when a waitlisted student took the free place. */
    public ?Registration $promoted = null;

    /** What observers did, shown back to the person who triggered it. */
    public array $outcomes = [];

    public function __construct()
    {
        $this->observers = new SplObjectStorage();
    }

    /** The subject wired with the standard observers. */
    public static function standard(): self
    {
        $s = new self();
        $s->attach(new MeritAwardObserver());
        $s->attach(new WaitlistPromotionObserver());
        $s->attach(new ParticipantNoticeObserver()); // after the two above, so it can tell students what they did
        $s->attach(new ActivityLogObserver());

        return $s;
    }

    public function attach(SplObserver $observer): void
    {
        $this->observers->attach($observer);
    }

    public function detach(SplObserver $observer): void
    {
        $this->observers->detach($observer);
    }

    public function announce(string $what, mixed $subject): array
    {
        $this->what = $what;
        $this->subject = $subject;
        $this->outcomes = [];
        $this->promoted = null;
        $this->notify();

        return $this->outcomes;
    }

    public function notify(): void
    {
        foreach ($this->observers as $observer) {
            $observer->update($this);
        }
    }
}
