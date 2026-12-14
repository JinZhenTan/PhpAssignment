<?php

/*
 * Module 6: Event Registration, Attendance and Merit
 * Author: Tang Jun Ping (Member C)
 * When an attendance is recorded, award the event's merit, plus the committee
 * bonus if the student is on the committee of the organising club.
 */

namespace App\Patterns\Observer;

use App\Models\Attendance;
use App\Models\ClubMembership;
use App\Models\MeritRecord;
use App\Support\CampusSettings;
use SplObserver;
use SplSubject;

class MeritAwardObserver implements SplObserver
{
    public function update(SplSubject $activity): void
    {
        if (! $activity instanceof EventActivity || $activity->what !== EventActivity::ATTENDANCE_RECORDED) {
            return;
        }
        /** @var Attendance $attendance */
        $attendance = $activity->subject;
        $registration = $attendance->registration->loadMissing('event');
        $event = $registration->event;

        $committee = ClubMembership::where('club_id', $event->club_id)->where('student_id', $registration->student_id)
            ->where('status', 'approved')->where('position', '!=', 'member')->exists();
        $points = $event->merit_points + ($committee ? CampusSettings::rule('committee_bonus') : 0);

        MeritRecord::firstOrCreate(['attendance_id' => $attendance->id], [
            'student_id' => $registration->student_id, 'points' => $points, 'awarded_at' => now(),
        ]);
        $activity->outcomes[] = "{$points} merit points awarded".($committee ? ' (includes committee bonus)' : '').'.';
    }
}
