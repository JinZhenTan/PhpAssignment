<?php

/*
 * Modules 5 and 6: Event Proposal and Approval; Registration, Attendance and Merit
 * Author: Tang Jun Ping (Member C)
 *
 * Story: committees propose events, which also requests the venue. The advisor
 * approves the event and Facilities approves the venue; only then can students
 * register. Tickets are scanned at the door, which records attendance and merit
 * (committee members of the organising club get the bonus).
 */

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Booking;
use App\Models\Club;
use App\Models\ClubMembership;
use App\Models\Event;
use App\Models\Facility;
use App\Models\MeritRecord;
use App\Models\Registration;
use App\Support\CampusSettings;
use Carbon\Carbon;
use Database\Seeders\Concerns\SeedsStory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class EventsAndMeritSeeder extends Seeder
{
    use SeedsStory;

    public function run(): void
    {
        $badminton = Club::where('name', 'Badminton Club')->first();
        $computing = Club::where('name', 'Computer Society')->first();
        $rotaract = Club::where('name', 'Rotaract Club')->first();
        $hall = Facility::where('name', 'Whole hall')->first();
        $dkb = Facility::where('name', 'DK B')->first();
        $dka = Facility::where('name', 'DK A')->first();

        // Completed events with attendance and merit.
        $friendly = $this->event($badminton, 'Badminton Friendly vs USM', 'sports', $this->daysAgo(22, '09:00'), 5, 40, 'completed', $hall, 'lee.chonghao');
        $this->registerAndAttend($friendly, ['tan.meiling', 'arjun.nair', 'chong.kaixuan', 'aiman.rahman', 'farah.aziz', 'lim.weijie', 'hafiz.ismail'], ['wong.jiahui']);

        $trees = $this->event($rotaract, 'Campus Tree Planting', 'community', $this->daysAgo(36, '08:00'), 3, 30, 'completed', $dka, 'kavitha.raj');
        $this->registerAndAttend($trees, ['priya.menon', 'farah.aziz', 'aiman.rahman', 'siew.huimin'], []);

        $git = $this->event($computing, 'Intro to Git Workshop', 'academic', $this->daysAgo(64, '14:00'), 3, 40, 'completed', $dkb, 'yeoh.siewlan');
        $this->registerAndAttend($git, ['ong.zixuan', 'aiman.rahman', 'tan.meiling', 'kavin.raj'], []);

        // Approved, open for registration.
        $clinic = $this->event($badminton, 'Beginner Badminton Clinic', 'sports', $this->daysAhead(27, '09:00'), 4, 60, 'approved', $hall, 'lee.chonghao');
        foreach (['nur.syafiqah', 'daniel.teoh', 'siew.huimin', 'farah.aziz'] as $mail) {
            $this->register($clinic, $mail, 'registered', $this->daysAgo(random_int(1, 5)));
        }

        // Approved, full: later sign-ups are waitlisted.
        $hack = $this->event($computing, 'Hackathon Briefing', 'academic', $this->daysAhead(24, '18:00'), 2, 4, 'approved', $dkb, 'yeoh.siewlan');
        foreach (['ong.zixuan', 'kavin.raj', 'aiman.rahman', 'arjun.nair'] as $mail) {
            $this->register($hack, $mail, 'registered', $this->daysAgo(4));
        }
        foreach (['daniel.teoh', 'tan.meiling'] as $mail) {
            $this->register($hack, $mail, 'waitlisted', $this->daysAgo(2));
        }

        // Submitted, waiting for the advisor; the venue request waits for Facilities.
        $this->event($badminton, 'Inter-varsity Friendly', 'sports', $this->daysAhead(41, '09:00'), 8, 40, 'pending', $hall, null);

        // A draft that has not been submitted (no venue requested yet).
        $draft = Event::create(['club_id' => $badminton->id, 'title' => 'Committee Planning Meeting', 'description' => 'Plan next semester.',
            'category' => 'sports', 'start_datetime' => $this->daysAhead(26, '17:00'), 'end_datetime' => $this->daysAhead(26, '18:00'),
            'quota' => 8, 'budget' => 0, 'merit_points' => 0, 'status' => 'draft']);
        $this->at($draft, $this->daysAgo(1));
    }

    private function event(Club $club, string $title, string $cat, Carbon $start, int $hours, int $quota, string $status, Facility $venue, ?string $advisor, ?string $unused = null): Event
    {
        $submitted = $start->copy()->subDays(21);
        $event = Event::create([
            'club_id' => $club->id, 'title' => $title, 'description' => "$title organised by {$club->name}.",
            'category' => $cat, 'start_datetime' => $start, 'end_datetime' => $start->copy()->addHours($hours),
            'quota' => $quota, 'budget' => $quota * 5, 'merit_points' => CampusSettings::rule('default_merit'),
            'status' => $status, 'approved_by' => $advisor ? $this->user($advisor)->id : null,
        ]);
        $this->at($event, $submitted->lt(now()) ? $submitted : now()->subDay());

        // Submitting the proposal requested the venue; Facilities approved it unless still pending.
        $venueStatus = match ($status) {
            'pending' => 'pending',
            'completed' => 'checked_in',
            default => 'confirmed',
        };
        $booking = Booking::create([
            'facility_id' => $venue->id, 'event_id' => $event->id, 'booking_type' => 'club',
            'start_datetime' => $start, 'end_datetime' => $start->copy()->addHours($hours), 'status' => $venueStatus,
            'approved_by' => $venueStatus === 'pending' ? null : $this->user('siti.nurhaliza')->id,
            'checked_in_at' => $venueStatus === 'checked_in' ? $start : null,
        ]);
        $event->update(['venue_booking_id' => $booking->id]);

        return $event;
    }

    private function register(Event $event, string $mail, string $status, Carbon $when): Registration
    {
        return Registration::create(['event_id' => $event->id, 'student_id' => $this->user($mail)->id,
            'qr_token' => Str::random(40), 'status' => $status, 'registered_at' => $when]);
    }

    /** Attendees were scanned at the door; absentees registered but get no merit. */
    private function registerAndAttend(Event $event, array $attended, array $absent): void
    {
        $president = ClubMembership::where('club_id', $event->club_id)->where('position', 'president')->where('status', 'approved')->first();
        $bonus = CampusSettings::rule('committee_bonus');

        foreach (array_merge($attended, $absent) as $mail) {
            $reg = $this->register($event, $mail, 'registered', $event->start_datetime->copy()->subDays(7));
            if (! in_array($mail, $attended, true)) {
                continue;
            }
            $scan = $event->start_datetime->copy()->addMinutes(random_int(0, 20));
            $attendance = Attendance::create(['registration_id' => $reg->id, 'check_in_time' => $scan,
                'scanned_by' => $president?->student_id ?? $this->user('siti.nurhaliza')->id]);
            $isCommittee = ClubMembership::where('club_id', $event->club_id)->where('student_id', $reg->student_id)
                ->where('status', 'approved')->where('position', '!=', 'member')->exists();
            MeritRecord::create(['attendance_id' => $attendance->id, 'student_id' => $reg->student_id,
                'points' => $event->merit_points + ($isCommittee ? $bonus : 0), 'awarded_at' => $scan]);
        }
    }
}
