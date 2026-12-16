<?php

/*
 * Module 6: Event Registration, Attendance and Merit
 * Author: Tang Jun Ping (Member C)
 * Tells students what an event activity meant for them: merit earned at the door,
 * a place freed up from the waitlist, or the event being called off.
 */

namespace App\Patterns\Observer;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\MeritRecord;
use App\Models\Registration;
use App\Support\Notify;
use SplObserver;
use SplSubject;

class ParticipantNoticeObserver implements SplObserver
{
    public function update(SplSubject $activity): void
    {
        if (! $activity instanceof EventActivity) {
            return;
        }
        match ($activity->what) {
            EventActivity::ATTENDANCE_RECORDED    => $this->attended($activity->subject),
            EventActivity::REGISTRATION_CANCELLED => $this->promoted($activity),
            EventActivity::EVENT_CANCELLED        => $this->cancelled($activity),
            default                               => null,
        };
    }

    private function attended(Attendance $attendance): void
    {
        $registration = $attendance->registration->loadMissing('event');
        $points = MeritRecord::where('attendance_id', $attendance->id)->value('points');
        Notify::user($registration->student_id, 'Attendance recorded',
            "You were checked in at {$registration->event->title}.".($points ? " You earned {$points} merit points." : ''),
            'merit.mine', [], 'good');
    }

    private function promoted(EventActivity $activity): void
    {
        if ($next = $activity->promoted) {
            $event = $next->event;
            Notify::user($next->student_id, 'You have a place', "A place opened at {$event->title} on {$event->start_datetime->format('j M H:i')}. Your ticket is ready.",
                'events.ticket', [$next->id], 'good');
        }
    }

    /** Everyone still holding a place or waiting for one hears why the event is off. */
    private function cancelled(EventActivity $activity): void
    {
        /** @var Event $event */
        $event = $activity->subject;
        $students = Registration::where('event_id', $event->id)->whereIn('status', ['registered', 'waitlisted'])->pluck('student_id');
        Notify::users($students, "{$event->title} is cancelled", $event->rejection_reason ?: 'The club called off the event.', 'events.show', [$event->id], 'bad');
        if ($students->isNotEmpty()) {
            $activity->outcomes[] = $students->count().' '.\Illuminate\Support\Str::plural('student', $students->count()).' with a place or on the waitlist '.($students->count() === 1 ? 'was' : 'were').' told.';
        }
    }
}
