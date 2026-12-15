<?php

/*
 * Module 6: Event Registration, Attendance and Merit
 * Author: Tang Jun Ping (Member C)
 * When a registered student cancels, the first student on the waitlist takes the place.
 */

namespace App\Patterns\Observer;

use App\Models\Registration;
use SplObserver;
use SplSubject;

class WaitlistPromotionObserver implements SplObserver
{
    public function update(SplSubject $activity): void
    {
        if (! $activity instanceof EventActivity || $activity->what !== EventActivity::REGISTRATION_CANCELLED) {
            return;
        }
        $event = $activity->subject->event;
        $taken = $event->registrations()->where('status', 'registered')->count();
        if ($taken >= $event->quota) {
            return;
        }
        $next = Registration::with('student.user')->where('event_id', $event->id)->where('status', 'waitlisted')->orderBy('registered_at')->orderBy('id')->first();
        if ($next) {
            $next->update(['status' => 'registered']);
            $activity->promoted = $next;
            $activity->outcomes[] = $next->student->user->name.' moved from the waitlist into the free place.';
        }
    }
}
