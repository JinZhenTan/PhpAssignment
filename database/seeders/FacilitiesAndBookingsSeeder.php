<?php

/*
 * Modules 3 and 4: Facilities and Fault Reporting, Facility Booking
 * Author: Tan Jin Zhen (Member B)
 *
 * Story: the Facilities officer adds the bookable spaces on the official Penang map.
 * Students book courts and rooms and check in at the counter. Wong Jia Hui missed
 * 3 bookings in 30 days, so the system banned booking for 7 days. A torn net put
 * Badminton Court Middle under maintenance.
 */

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\FaultReport;
use App\Models\Restriction;
use Database\Seeders\Concerns\SeedsStory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class FacilitiesAndBookingsSeeder extends Seeder
{
    use SeedsStory;

    public function run(): void
    {
        // 1. Facilities officer adds facilities (venue numbers follow the official campus map).
        $hall = $this->facility('Whole hall', 'hall', '6', 'club', 400, '08:00', '23:00', 4, 30);
        $left = $this->facility('Badminton Court Left', 'badminton_court', '6', 'student', 8, '08:00', '23:00', 2, 7, $hall->id);
        $middle = $this->facility('Badminton Court Middle', 'badminton_court', '6', 'student', 8, '08:00', '23:00', 2, 7, $hall->id);
        $right = $this->facility('Badminton Court Right', 'badminton_court', '6', 'student', 8, '08:00', '23:00', 2, 7, $hall->id);
        $basket = $this->facility('Basketball Court', 'basketball_court', '12', 'student', 20, '08:00', '22:00');
        $netball = $this->facility('Netball Court', 'netball_court', '12', 'student', 20, '08:00', '22:00');
        $tt = $this->facility('Table Tennis Room', 'ping_pong', '11', 'both', 16, '08:00', '22:00');
        $lab = $this->facility('Computer Lab 1', 'room', '1', 'student', 40, '08:00', '22:00');
        $dr1 = $this->facility('Discussion Room 1', 'room', '10', 'student', 8, '08:30', '21:00');
        $dr2 = $this->facility('Discussion Room 2', 'room', '10', 'student', 8, '08:30', '21:00');
        $this->facility('I-Sparks Co-working Space', 'room', '5', 'student', 30, '08:00', '22:00');
        $this->facility('DK A', 'room', '8', 'club', 150, '08:00', '22:00', 4, 30);
        $this->facility('DK B', 'room', '8', 'club', 120, '08:00', '22:00', 4, 30);

        $siti = $this->user('siti.nurhaliza');

        // 2. Past personal bookings that were checked in at the counter.
        foreach ([
            ['aiman.rahman', $left, 20, '10:00'], ['aiman.rahman', $dr2, 13, '16:00'], ['farah.aziz', $right, 12, '18:00'],
            ['chong.kaixuan', $basket, 9, '17:00'], ['lim.weijie', $tt, 6, '15:00'], ['tan.meiling', $left, 4, '19:00'],
            ['hafiz.ismail', $basket, 3, '17:00'], ['arjun.nair', $lab, 2, '14:00'],
        ] as [$mail, $fac, $ago, $time]) {
            $start = $this->daysAgo($ago, $time);
            $this->book($mail, $fac, $start, 'checked_in', $start->copy()->addMinutes(5));
        }

        // 3. Wong Jia Hui: three no-shows within 30 days -> the third triggered a 7-day booking ban.
        foreach ([16, 11, 3] as $ago) {
            $this->book('wong.jiahui', $right, $this->daysAgo($ago, '20:00'), 'no_show');
        }
        $this->at(Restriction::create([
            'user_id' => $this->user('wong.jiahui')->id, 'type' => 'booking_ban',
            'reason' => 'Automatic: 3 no-shows within 30 days', 'start_date' => $this->daysAgo(3)->toDateString(),
            'end_date' => $this->daysAhead(4)->toDateString(), 'status' => 'active',
        ]), $this->daysAgo(3, '20:16'));
        // Aiman's single no-show this month (1 of 3).
        $this->book('aiman.rahman', $netball, $this->daysAgo(8, '17:00'), 'no_show');
        // A cancelled booking.
        $this->book('farah.aziz', $dr1, $this->daysAhead(2, '10:00'), 'cancelled');

        // 4. Upcoming confirmed bookings (each has a QR pass).
        $this->book('aiman.rahman', $left, $this->daysAhead(1, '10:00'), 'confirmed');
        $this->book('aiman.rahman', $dr2, $this->daysAhead(3, '16:00'), 'confirmed', null, 1);
        $this->book('tan.meiling', $right, $this->daysAhead(1, '18:00'), 'confirmed');
        $this->book('lim.weijie', $tt, $this->daysAhead(2, '15:00'), 'confirmed');
        $this->book('chong.kaixuan', $basket, $this->daysAhead(5, '17:00'), 'confirmed');

        // 5. Fault reports: one fixed, one in repair (court closed), one new.
        $old = FaultReport::create(['facility_id' => $dr2->id, 'reported_by' => $this->user('aiman.rahman')->id, 'assigned_to' => $siti->id,
            'description' => 'Projector does not turn on.', 'priority' => 'low', 'status' => 'resolved', 'resolved_at' => $this->daysAgo(40, '15:00')]);
        $this->at($old, $this->daysAgo(42, '10:12'));
        $net = FaultReport::create(['facility_id' => $middle->id, 'reported_by' => $this->user('lim.weijie')->id, 'assigned_to' => $siti->id,
            'description' => 'Net torn on the left post.', 'priority' => 'high', 'status' => 'in_progress']);
        $this->at($net, $this->daysAgo(2, '19:40'));
        $middle->update(['status' => 'under_maintenance']);
        $ac = FaultReport::create(['facility_id' => $tt->id, 'reported_by' => $this->user('nur.syafiqah')->id,
            'description' => 'Air conditioning leaking near the door.', 'priority' => 'medium', 'status' => 'open']);
        $this->at($ac, now()->setTimeFromTimeString('08:40'));
    }

    private function facility(string $name, string $type, string $loc, string $by, int $cap, string $open, string $close, int $maxH = 2, int $adv = 7, ?int $parent = null): Facility
    {
        $f = Facility::create(['name' => $name, 'type' => $type, 'location' => $loc, 'parent_id' => $parent, 'capacity' => $cap,
            'bookable_by' => $by, 'open_time' => $open, 'close_time' => $close, 'max_hours_per_booking' => $maxH, 'advance_days' => $adv]);

        return $this->at($f, $this->daysAgo(680));
    }

    private function book(string $mail, Facility $fac, $start, string $status, $checkedIn = null, int $hours = 2): Booking
    {
        $b = Booking::create([
            'facility_id' => $fac->id, 'student_id' => $this->user($mail)->id, 'booking_type' => 'personal',
            'start_datetime' => $start, 'end_datetime' => $start->copy()->addHours($hours), 'status' => $status,
            'checked_in_at' => $checkedIn, 'qr_token' => in_array($status, ['confirmed', 'checked_in']) ? Str::random(40) : null,
        ]);

        return $this->at($b, $start->copy()->subDays(2));
    }
}
