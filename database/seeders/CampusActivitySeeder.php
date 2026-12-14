<?php

/*
 * Extra demo data for all 8 modules (shared by all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 *
 * Runs after the four story seeders and fills the campus with a semester of normal
 * activity: about 60 more students, 10 more clubs, past and upcoming events with
 * attendance and merit, booking history, fault reports and equipment loans.
 * Every row follows the same rules the system enforces (no clashing bookings,
 * one booking per facility type per day, at most 2 tagged items, one committee
 * post per student), so nothing here contradicts the story accounts.
 * A fixed random seed makes every reseed produce the same data.
 */

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Booking;
use App\Models\Club;
use App\Models\ClubMembership;
use App\Models\Equipment;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\Event;
use App\Models\Facility;
use App\Models\FaultReport;
use App\Models\LoanLine;
use App\Models\MeritRecord;
use App\Models\Registration;
use App\Models\Restriction;
use App\Models\User;
use App\Patterns\FactoryMethod\UserProfileFactory;
use Carbon\Carbon;
use Database\Seeders\Concerns\SeedsStory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CampusActivitySeeder extends Seeder
{
    use SeedsStory;

    private const FIRST = ['Jia Le', 'Wei Ming', 'Xin Yi', 'Zhi Hao', 'Hui Ying', 'Kai Wen', 'Yi Ting', 'Jun Hao', 'Shu Qi', 'Zi Yang', 'En Qi', 'Yong Sheng',
        'Irfan', 'Aisyah', 'Danial', 'Hajar', 'Amirul', 'Izzah', 'Haziq', 'Sofea', 'Balqis', 'Syahmi',
        'Harish', 'Deepa', 'Thivya', 'Shalini', 'Ravi', 'Kishen', 'Janani', 'Varun'];
    private const LAST_CN = ['Tan', 'Lim', 'Lee', 'Ng', 'Wong', 'Chan', 'Ooi', 'Teh', 'Khoo', 'Cheah', 'Yeoh', 'Loh', 'Chuah', 'Low', 'Ang'];
    private const LAST_MY = ['Hakim', 'Rahman', 'Kamal', 'Ismail', 'Yusof', 'Zainal', 'Hassan', 'Ariffin'];
    private const LAST_IN = ['Kumar', 'Raman', 'Muthu', 'Rajan', 'Suresh', 'Pillai', 'Nair', 'Krishnan'];

    /** name => [description, advisor, approved days ago, category, venue, event titles]. */
    private const CLUBS = [
        'Chess Club' => ['Weekly casual games, rated tournaments and puzzle nights.', 'yeoh.siewlan', 600, 'academic', 'DK B', ['Rapid Chess Open', 'Endgame Study Night', 'Blitz Ladder Finals', 'Chess for Beginners']],
        'Music Society' => ['Jam sessions, acoustic nights and the annual campus concert.', 'chan.meifong', 580, 'cultural', 'Whole hall', ['Acoustic Night', 'Battle of the Bands', 'Open Mic Evening', 'Year-end Concert']],
        'Dance Club' => ['Street, contemporary and cultural dance classes for all levels.', 'chan.meifong', 520, 'cultural', 'Whole hall', ['Street Dance Workshop', 'Cultural Dance Showcase', 'Dance Battle Night', 'K-pop Cover Session']],
        'Basketball Club' => ['Training twice a week and friendlies with other Penang campuses.', 'ahmad.faizal', 610, 'sports', 'Whole hall', ['3x3 Tournament', 'Shooting Clinic', 'Friendly vs USM', 'Freshers Pickup Games']],
        'Debate Society' => ['Parliamentary debate practice and inter-varsity competitions.', 'nurul.huda', 560, 'academic', 'DK A', ['Freshers Debate Cup', 'Public Speaking Workshop', 'Mock Parliament', 'Debate Judging Clinic']],
        'Chinese Cultural Society' => ['Calligraphy, festivals and the Mid-Autumn celebration.', 'lau.kokkeong', 640, 'cultural', 'DK A', ['Mid-Autumn Lantern Night', 'Calligraphy Workshop', 'Chinese New Year Dinner', 'Tea Appreciation Talk']],
        'Hiking Club' => ['Weekend hikes around Penang Hill and Bukit Mertajam.', 'ahmad.faizal', 450, 'community', 'DK B', ['Penang Hill Trek Briefing', 'Trail Safety Talk', 'Hike and Clean-up Briefing', 'Navigation Basics']],
        'Esports Club' => ['Casual and competitive gaming, with an inter-campus league.', 'lau.kokkeong', 400, 'academic', 'DK B', ['Campus Valorant Cup', 'Mobile Legends Showdown', 'Shoutcasting Workshop', 'Esports Career Talk']],
        'Entrepreneurship Club' => ['Pitch nights, startup talks and the campus bazaar.', 'kavitha.raj', 500, 'academic', 'DK A', ['Pitch Night', 'Startup Founder Talk', 'Campus Bazaar Briefing', 'Business Model Workshop']],
        'Volunteer Corps' => ['Food bank drives, beach clean-ups and tuition for children.', 'nurul.huda', 470, 'community', 'Table Tennis Room', ['Food Bank Packing', 'Beach Clean-up Briefing', 'Charity Tuition Training', 'Blood Donation Drive']],
    ];

    private array $joinedAgo = [];     // user id => days since registering
    private array $committee = [];     // user ids already holding a post
    private array $noShowAt = [];      // user id => list of no-show dates
    private array $lateAt = [];        // user id => list of late return dates
    private array $linked = [];        // facility id => linked facility ids

    public function run(): void
    {
        mt_srand(2026);

        $this->staff();
        $students = $this->students();
        $clubs = $this->clubs($students);
        $this->events($clubs, $students);
        $this->bookings($students);
        $this->faults($students);
        $this->loans($students);
        $this->pastBans($students);
    }

    // ---------------------------------------------------------------- Module 1

    private function staff(): void
    {
        $pw = DatabaseSeeder::DEMO_PASSWORD;
        foreach ([
            ['Chan Mei Fong', 'chan.meifong', 'S0733', 'Faculty of Social Science and Humanities', 'Lecturer'],
            ['Ahmad Faizal', 'ahmad.faizal', 'S0541', 'Centre for Pre-University Studies', 'Senior Lecturer'],
            ['Nurul Huda', 'nurul.huda', 'S0968', 'Faculty of Communication and Creative Industries', 'Lecturer'],
            ['Lau Kok Keong', 'lau.kokkeong', 'S0819', 'Faculty of Computing and Information Technology', 'Lecturer'],
            ['Muhammad Faris', 'muhammad.faris', 'S1107', User::FACILITIES_DEPARTMENT, 'Facilities Assistant'],
        ] as $i => [$name, $mail, $no, $dept, $pos]) {
            $u = UserProfileFactory::for('staff')->createAccount([
                'name' => $name, 'email' => "$mail@tarc.edu.my", 'password' => $pw,
                'staff_no' => $no, 'department' => $dept, 'position' => $pos, 'phone' => '04-899 '.(5240 + $i),
            ]);
            $this->at($u, $this->daysAgo(660 - $i * 40));
        }
    }

    /** @return array<int, User> active new students */
    private function students(): array
    {
        $pw = DatabaseSeeder::DEMO_PASSWORD;
        $used = User::pluck('name')->flip()->all();
        $out = [];
        for ($n = 0; count($out) < 64; $n++) {
            $first = self::FIRST[mt_rand(0, count(self::FIRST) - 1)];
            $group = array_search($first, self::FIRST) < 12 ? self::LAST_CN : (array_search($first, self::FIRST) < 22 ? self::LAST_MY : self::LAST_IN);
            $last = $group[mt_rand(0, count($group) - 1)];
            $name = $group === self::LAST_CN ? "$last $first" : "$first $last";
            if (isset($used[$name])) {
                continue;
            }
            $used[$name] = true;

            $intake = [23, 24, 24, 25, 25, 25][mt_rand(0, 5)];
            $ago = match ($intake) { 23 => mt_rand(500, 700), 24 => mt_rand(300, 480), default => mt_rand(30, 280) };
            $u = UserProfileFactory::for('student')->createAccount([
                'name' => $name, 'email' => Str::of($name)->lower()->replace(' ', '.').'@student.tarc.edu.my', 'password' => $pw,
                'student_no' => sprintf('%dWMR%05d', $intake, 5000 + $n * 37 % 4999),
                'programme' => ['RSD', 'RIS', 'RDS', 'RIT', 'RSW'][mt_rand(0, 4)], 'year_of_study' => 26 - $intake,
                'tutorial_group' => 'G'.mt_rand(1, 6), 'phone' => '01'.mt_rand(1, 9).'-'.mt_rand(200, 999).' '.mt_rand(1000, 9999),
            ]);
            $this->at($u, $this->daysAgo($ago, sprintf('%02d:%02d', mt_rand(8, 22), mt_rand(0, 59))));
            $this->joinedAgo[$u->id] = $ago;
            $out[] = $u;
        }

        // Five of the earliest students have graduated: their accounts are inactive.
        foreach (array_slice(collect($out)->sortByDesc(fn ($u) => $this->joinedAgo[$u->id])->all(), 0, 5) as $u) {
            $u->update(['status' => 'inactive']);
        }

        return array_values(array_filter($out, fn ($u) => $u->status === 'active'));
    }

    // ---------------------------------------------------------------- Module 2

    /** @return array<string, Club> */
    private function clubs(array $students): array
    {
        $clubs = [];
        foreach (self::CLUBS as $name => [$desc, $advisor, $ago]) {
            $club = Club::create(['name' => $name, 'description' => $desc, 'advisor_id' => $this->user($advisor)->id, 'status' => 'approved']);
            $this->at($club, $this->daysAgo($ago + 7));
            $pool = $this->shuffle(array_filter($students, fn ($u) => $this->joinedAgo[$u->id] > 20));

            // Committee: each post goes to a different student who holds no other post.
            $posts = ['president', 'secretary', 'treasurer'];
            foreach ($pool as $u) {
                if (! $posts) {
                    break;
                }
                if (isset($this->committee[$u->id])) {
                    continue;
                }
                $this->committee[$u->id] = true;
                $this->member($club, $u, array_shift($posts), $ago);
            }

            // Members, then a few requests still waiting and one rejected.
            $members = 0;
            $target = mt_rand(8, 20);
            foreach ($pool as $u) {
                if (ClubMembership::where('club_id', $club->id)->where('student_id', $u->id)->exists()) {
                    continue;
                }
                if ($members < $target) {
                    $this->member($club, $u, 'member', $ago);
                    $members++;
                } elseif ($members < $target + mt_rand(1, 3)) {
                    $this->at(ClubMembership::create(['club_id' => $club->id, 'student_id' => $u->id, 'status' => 'pending']), $this->daysAgo(mt_rand(0, 6), '13:00'));
                    $members++;
                } else {
                    $this->at(ClubMembership::create(['club_id' => $club->id, 'student_id' => $u->id, 'status' => 'rejected']), $this->daysAgo(mt_rand(45, 120), '11:00'));
                    break;
                }
            }
            $clubs[$name] = $club;
        }

        // A club that stopped running, and an application Student Affairs rejected.
        $drama = Club::create(['name' => 'Drama Club', 'description' => 'Stage plays and improv. Inactive since its members graduated.', 'advisor_id' => $this->user('chan.meifong')->id, 'status' => 'inactive']);
        $this->at($drama, $this->daysAgo(690));
        $anime = Club::create(['name' => 'Anime Appreciation Club', 'description' => 'Screenings and discussions. Rejected: overlaps with an existing interest group; reapply with a clearer plan.', 'advisor_id' => $this->user('lau.kokkeong')->id, 'status' => 'rejected']);
        $this->at($anime, $this->daysAgo(75));

        return $clubs;
    }

    private function member(Club $club, User $u, string $position, int $clubAgo): void
    {
        $max = min($clubAgo, $this->joinedAgo[$u->id]) - 1;
        ClubMembership::create(['club_id' => $club->id, 'student_id' => $u->id, 'position' => $position, 'status' => 'approved',
            'joined_at' => $this->daysAgo($position === 'member' ? mt_rand(min(10, $max), $max) : $max, '12:00')]);
    }

    // ---------------------------------------------------------------- Modules 5 and 6

    private function events(array $clubs, array $students): void
    {
        $bonus = (int) config('campus.rules.committee_bonus');
        $starts = ['09:00', '14:00', '19:00'];
        foreach (self::CLUBS as $name => [, $advisor, $clubAgo, $category, $venueName, $titles]) {
            $club = $clubs[$name];
            $venue = Facility::where('name', $venueName)->first();
            $hours = $venue->max_hours_per_booking >= 3 ? mt_rand(2, 3) : 2;
            $advisorId = $this->user($advisor)->id;
            $members = ClubMembership::where('club_id', $club->id)->where('status', 'approved')->get();
            $committeeIds = $members->where('position', '!=', 'member')->pluck('student_id')->all();
            $president = $members->firstWhere('position', 'president');

            // Three past events, completed with attendance and merit.
            foreach (array_slice($titles, 0, 3) as $i => $title) {
                $start = $this->slot($venue, fn () => $this->daysAgo(mt_rand(25 + $i * 50, 70 + $i * 50), $starts[mt_rand(0, 2)]), $hours);
                $event = $this->event($club, $title, $category, $start, $hours, mt_rand(30, 80), 'completed', $venue, $advisorId);
                $pool = $this->shuffle(array_merge($members->pluck('student_id')->all(), array_map(fn ($u) => $u->id, $students)));
                $taken = 0;
                foreach (array_unique($pool) as $sid) {
                    if ($taken >= min($event->quota, mt_rand(12, 30))) {
                        break;
                    }
                    if (($this->joinedAgo[$sid] ?? 999) <= $start->diffInDays(now()) + 3) {
                        continue;    // not registered on the system yet
                    }
                    $taken++;
                    $when = $start->copy()->subDays(mt_rand(1, 10))->setTime(mt_rand(8, 22), mt_rand(0, 59));
                    $roll = mt_rand(1, 100);
                    $reg = Registration::create(['event_id' => $event->id, 'student_id' => $sid, 'qr_token' => Str::random(40),
                        'status' => $roll <= 6 ? 'cancelled' : 'registered', 'registered_at' => $when]);
                    if ($roll <= 18) {
                        continue;    // cancelled, or registered but did not come
                    }
                    $scan = $start->copy()->subMinutes(15)->addMinutes(mt_rand(0, 45));
                    $att = Attendance::create(['registration_id' => $reg->id, 'check_in_time' => $scan, 'scanned_by' => $president->student_id]);
                    MeritRecord::create(['attendance_id' => $att->id, 'student_id' => $sid,
                        'points' => $event->merit_points + (in_array($sid, $committeeIds, true) ? $bonus : 0), 'awarded_at' => $scan]);
                }
            }

            // One upcoming approved event open for registration (every third one is full with a waitlist).
            $start = $this->slot($venue, fn () => $this->daysAhead(mt_rand(8, 45), $starts[mt_rand(0, 2)]), $hours);
            $full = $club->id % 3 === 0;
            $event = $this->event($club, $titles[3], $category, $start, $hours, $full ? 10 : mt_rand(40, 80), 'approved', $venue, $advisorId);
            foreach (array_slice($this->shuffle(array_map(fn ($u) => $u->id, $students)), 0, $full ? 13 : mt_rand(5, 25)) as $i => $sid) {
                Registration::create(['event_id' => $event->id, 'student_id' => $sid, 'qr_token' => Str::random(40),
                    'status' => $full && $i >= 10 ? 'waitlisted' : 'registered', 'registered_at' => $this->daysAgo(mt_rand(0, 6), sprintf('%02d:%02d', mt_rand(8, 22), mt_rand(0, 59)))->addSeconds($i)]);
            }

            // Some clubs also have a proposal waiting, a rejected one or a cancelled one.
            match ($club->id % 4) {
                0 => $this->event($club, 'Semester Kick-off', $category, $this->slot($venue, fn () => $this->daysAhead(mt_rand(30, 60), '19:00'), 2), 2, 60, 'pending', $venue, null),
                1 => $this->event($club, 'Overnight Gathering', $category, $this->daysAhead(mt_rand(20, 40), '20:00'), 2, 100, 'rejected', $venue, $advisorId,
                    'Ends too late for campus rules. Please move it to finish by 22:00.'),
                2 => $this->event($club, 'Outdoor Screening', $category, $this->daysAhead(mt_rand(15, 35), '19:00'), 2, 50, 'cancelled', $venue, $advisorId),
                default => null,
            };
        }
    }

    /** Pick a start time at which the venue (and its linked courts) is free. */
    private function slot(Facility $venue, callable $pick, int $hours): Carbon
    {
        for ($try = 0; $try < 50; $try++) {
            $start = $pick();
            if ($this->free($venue, $start, $start->copy()->addHours($hours))) {
                return $start;
            }
        }

        throw new \RuntimeException("No free slot for {$venue->name}");
    }

    private function event(Club $club, string $title, string $cat, Carbon $start, int $hours, int $quota, string $status, Facility $venue, ?int $advisorId, ?string $reason = null): Event
    {
        $event = Event::create([
            'club_id' => $club->id, 'title' => $title, 'description' => "$title, organised by the {$club->name}. All students are welcome.",
            'category' => $cat, 'start_datetime' => $start, 'end_datetime' => $start->copy()->addHours($hours),
            'quota' => $quota, 'budget' => $quota * mt_rand(3, 8), 'merit_points' => mt_rand(2, 5), 'status' => $status,
            'approved_by' => in_array($status, ['approved', 'completed', 'cancelled'], true) ? $advisorId : null,
            'rejection_reason' => $reason,
        ]);
        $submitted = $start->copy()->subDays(mt_rand(14, 30));
        $this->at($event, $submitted->lt(now()) ? $submitted : now()->subDays(mt_rand(1, 3)));

        $bookingStatus = match ($status) {
            'pending' => 'pending',
            'completed' => 'checked_in',
            'approved' => 'confirmed',
            default => 'cancelled',
        };
        $booking = Booking::create([
            'facility_id' => $venue->id, 'event_id' => $event->id, 'booking_type' => 'club',
            'start_datetime' => $start, 'end_datetime' => $start->copy()->addHours($hours), 'status' => $bookingStatus,
            'approved_by' => in_array($bookingStatus, ['confirmed', 'checked_in'], true) ? $this->user(mt_rand(0, 1) ? 'siti.nurhaliza' : 'muhammad.faris')->id : null,
            'checked_in_at' => $bookingStatus === 'checked_in' ? $start->copy()->subMinutes(20) : null,
        ]);
        $this->at($booking, $event->created_at);
        $event->update(['venue_booking_id' => $booking->id]);

        return $event;
    }

    // ---------------------------------------------------------------- Modules 3 and 4

    private function bookings(array $students): void
    {
        $facilities = Facility::where('bookable_by', '!=', 'club')->get();
        $middle = $facilities->firstWhere('name', 'Badminton Court Middle');

        // Booking history over the last 60 days.
        for ($n = 0, $made = 0; $made < 220 && $n < 2000; $n++) {
            $u = $students[mt_rand(0, count($students) - 1)];
            $f = $facilities[mt_rand(0, $facilities->count() - 1)];
            $ago = mt_rand(1, min(60, $this->joinedAgo[$u->id] - 1));
            [$start, $end] = $this->time($f, $this->daysAgo($ago));
            if ($f->is($middle) && $ago <= 2 || ! $this->canBook($u, $f, $start, $end)) {
                continue;
            }
            $roll = mt_rand(1, 100);
            $status = $roll <= 85 ? 'checked_in' : ($roll <= 93 ? 'cancelled' : 'no_show');
            if ($status === 'no_show' && collect($this->noShowAt[$u->id] ?? [])->contains(fn ($d) => $d->diffInDays($start, true) < 31)) {
                $status = 'checked_in';    // keep everyone below the automatic ban
            }
            if ($status === 'no_show') {
                $this->noShowAt[$u->id][] = $start;
            }
            $this->personal($u, $f, $start, $end, $status);
            $made++;
        }

        // Upcoming confirmed bookings for the next 7 days, and a few later today.
        for ($n = 0, $made = 0; $made < 45 && $n < 1000; $n++) {
            $u = $students[mt_rand(0, count($students) - 1)];
            $f = $facilities[mt_rand(0, $facilities->count() - 1)];
            if ($f->is($middle)) {
                continue;    // under maintenance
            }
            [$start, $end] = $this->time($f, $this->daysAhead(mt_rand(0, 7)));
            if ($start->lt(now()->addHour()) || ! $this->canBook($u, $f, $start, $end)) {
                continue;
            }
            $this->personal($u, $f, $start, $end, mt_rand(1, 10) === 1 ? 'cancelled' : 'confirmed');
            $made++;
        }
    }

    /** A random start on the hour inside opening hours, 1 or 2 hours long. */
    private function time(Facility $f, Carbon $day): array
    {
        $hours = mt_rand(1, min(2, $f->max_hours_per_booking));
        $open = (int) ceil(Carbon::parse($f->open_time)->hour + Carbon::parse($f->open_time)->minute / 60);
        $close = Carbon::parse($f->close_time)->hour;
        $start = $day->copy()->setTime(mt_rand($open, $close - $hours), 0);

        return [$start, $start->copy()->addHours($hours)];
    }

    private function canBook(User $u, Facility $f, Carbon $start, Carbon $end): bool
    {
        $sameType = Booking::where('student_id', $u->id)->whereNotIn('status', ['cancelled', 'rejected'])
            ->whereDate('start_datetime', $start->toDateString())->whereHas('facility', fn ($q) => $q->where('type', $f->type))->exists();
        $busy = Booking::where('student_id', $u->id)->whereNotIn('status', ['cancelled', 'rejected'])
            ->where('start_datetime', '<', $end)->where('end_datetime', '>', $start)->exists();

        return ! $sameType && ! $busy && $this->free($f, $start, $end);
    }

    private function free(Facility $f, Carbon $start, Carbon $end): bool
    {
        $this->linked[$f->id] ??= $f->linkedIds();

        return ! Booking::whereIn('facility_id', $this->linked[$f->id])->whereNotIn('status', ['cancelled', 'rejected'])
            ->where('start_datetime', '<', $end)->where('end_datetime', '>', $start)->exists();
    }

    private function personal(User $u, Facility $f, Carbon $start, Carbon $end, string $status): void
    {
        $b = Booking::create(['facility_id' => $f->id, 'student_id' => $u->id, 'booking_type' => 'personal',
            'start_datetime' => $start, 'end_datetime' => $end, 'status' => $status,
            'checked_in_at' => $status === 'checked_in' ? $start->copy()->addMinutes(mt_rand(-12, 12)) : null,
            'qr_token' => in_array($status, ['confirmed', 'checked_in'], true) ? Str::random(40) : null]);
        $this->at($b, $start->copy()->subDays(mt_rand(0, min(6, max(0, (int) now()->diffInDays($start, false) + 6))))->setTime(mt_rand(7, 23), mt_rand(0, 59))->min(now()));
    }

    private function faults(array $students): void
    {
        $staff = [$this->user('siti.nurhaliza')->id, $this->user('muhammad.faris')->id];
        $problems = [
            ['Computer Lab 1', 'PC 14 shows no display.', 'medium'], ['Basketball Court', 'Rim on the east side is loose.', 'high'],
            ['Netball Court', 'Court lines are faded near the goal circle.', 'low'], ['Discussion Room 1', 'Whiteboard marker tray is broken.', 'low'],
            ['I-Sparks Co-working Space', 'Two power sockets near the window are not working.', 'medium'], ['Badminton Court Left', 'Floor is slippery near the service line.', 'high'],
            ['Table Tennis Room', 'Table 3 net clamp is missing.', 'low'], ['Discussion Room 2', 'Door lock sticks and is hard to open.', 'medium'],
            ['DK A', 'Projector image is blurry.', 'medium'], ['DK B', 'Microphone crackles during talks.', 'low'],
            ['Badminton Court Right', 'Light above the court flickers.', 'medium'], ['Computer Lab 1', 'Air conditioning too cold, thermostat stuck.', 'low'],
        ];
        foreach ($problems as $i => [$name, $desc, $priority]) {
            $reported = $this->daysAgo(mt_rand(10, 150), sprintf('%02d:%02d', mt_rand(8, 21), mt_rand(0, 59)));
            $f = FaultReport::create(['facility_id' => Facility::where('name', $name)->value('id'), 'reported_by' => $students[mt_rand(0, count($students) - 1)]->id,
                'assigned_to' => $staff[$i % 2], 'description' => $desc, 'priority' => $priority, 'status' => 'resolved',
                'resolved_at' => $reported->copy()->addDays(mt_rand(1, 6))->setTime(mt_rand(9, 17), 0)]);
            $this->at($f, $reported);
        }

        // Still open: a new report and one being repaired (the facility stays open).
        $this->at(FaultReport::create(['facility_id' => Facility::where('name', 'Computer Lab 1')->value('id'), 'reported_by' => $students[3]->id,
            'description' => 'Keyboard on PC 22 is missing several keys.', 'priority' => 'low', 'status' => 'open']), $this->daysAgo(1, '15:20'));
        $this->at(FaultReport::create(['facility_id' => Facility::where('name', 'DK A')->value('id'), 'reported_by' => $students[7]->id, 'assigned_to' => $staff[1],
            'description' => 'Ceiling speaker on the left side has no sound.', 'priority' => 'medium', 'status' => 'in_progress']), $this->daysAgo(4, '10:05'));
    }

    // ---------------------------------------------------------------- Modules 7 and 8

    private function loans(array $students): void
    {
        $mat = $this->at(Equipment::create(['name' => 'Yoga mat', 'category' => 'gym', 'is_tracked' => true, 'stock_quantity' => 10, 'max_per_loan' => 2]), $this->daysAgo(300));
        $mic = $this->at(Equipment::create(['name' => 'Wireless microphone', 'category' => 'events_av', 'is_tracked' => true, 'stock_quantity' => 4, 'max_per_loan' => 2]), $this->daysAgo(300));
        foreach ([[$mat, 'YM', 10], [$mic, 'MC', 4]] as [$eq, $prefix, $count]) {
            for ($i = 1; $i <= $count; $i++) {
                EquipmentItem::create(['equipment_id' => $eq->id, 'item_code' => sprintf('%s-%03d', $prefix, $i), 'status' => 'available']);
            }
        }
        $this->at(Equipment::create(['name' => 'Resistance band', 'category' => 'gym', 'is_tracked' => false, 'stock_quantity' => 30, 'max_per_loan' => 2]), $this->daysAgo(300));

        $staff = [$this->user('siti.nurhaliza')->id, $this->user('muhammad.faris')->id];
        $tracked = Equipment::where('is_tracked', true)->where('category', '!=', 'events_av')->get();
        $consumables = Equipment::where('is_tracked', false)->get();
        $available = fn (Equipment $eq) => EquipmentItem::where('equipment_id', $eq->id)->where('status', 'available')->inRandomOrder()->first();

        // Returned loans over the last 60 days: mostly on time, a few late, one damaged and one lost.
        for ($n = 0; $n < 90; $n++) {
            $u = $students[mt_rand(0, count($students) - 1)];
            $ago = mt_rand(1, min(60, $this->joinedAgo[$u->id] - 1));
            $collected = $this->daysAgo($ago, sprintf('%02d:%02d', mt_rand(9, 19), mt_rand(0, 59)));
            $eq = $tracked[mt_rand(0, $tracked->count() - 1)];
            $items = collect([$available($eq), mt_rand(1, 3) === 1 ? $available($eq) : null])->filter()->unique('id')->values()->all();
            if (! $items) {
                continue;
            }
            $late = mt_rand(1, 100) <= 6 && ! collect($this->lateAt[$u->id] ?? [])->contains(fn ($d) => $d->diffInDays($collected, true) < 31);
            $returned = $late ? $collected->copy()->addDay()->setTime(mt_rand(8, 11), mt_rand(0, 59)) : $collected->copy()->addMinutes(mt_rand(60, 240))->min($collected->copy()->setTime(21, 55));
            if ($late) {
                $this->lateAt[$u->id][] = $collected;
            }
            $condition = match ($n) { 40 => 'damaged', 70 => 'lost', default => 'good' };
            $loan = $this->loan($u, $collected, 'returned', $returned, $staff[$n % 2]);
            foreach ($items as $k => $item) {
                $c = $k === 0 ? $condition : 'good';
                LoanLine::create(['loan_id' => $loan->id, 'equipment_id' => $eq->id, 'item_id' => $item->id, 'quantity' => 1, 'return_condition' => $c]);
                if ($c !== 'good') {
                    $item->update(['status' => $c, 'condition_note' => $c === 'damaged' ? 'Returned with a torn strap' : 'Not returned; borrower reported it lost']);
                }
            }
            if (mt_rand(1, 3) === 1) {
                $cons = $consumables[mt_rand(0, $consumables->count() - 1)];
                LoanLine::create(['loan_id' => $loan->id, 'equipment_id' => $cons->id, 'quantity' => 1]);
                $cons->decrement('stock_quantity');
            }
        }

        // Today at the counter: items out now, and requests waiting to be collected.
        $today = $this->shuffle(array_filter($students, fn ($u) => ! isset($this->lateAt[$u->id])));
        foreach (array_slice($today, 0, 9) as $i => $u) {
            $eq = $tracked[mt_rand(0, $tracked->count() - 1)];
            $item = $available($eq);
            $requested = $i >= 6;
            $at = now()->copy()->subMinutes(mt_rand(20, 240));
            $loan = $this->loan($u, $at, $requested ? 'requested' : 'collected', null, $requested ? null : $staff[$i % 2]);
            LoanLine::create(['loan_id' => $loan->id, 'equipment_id' => $eq->id, 'item_id' => $item->id, 'quantity' => 1]);
            $item->update(['status' => $requested ? 'reserved' : 'on_loan']);
        }
    }

    private function loan(User $u, Carbon $at, string $status, ?Carbon $returned, ?int $staffId): EquipmentLoan
    {
        $loan = EquipmentLoan::create(['student_id' => $u->id, 'status' => $status, 'requested_at' => $at->copy()->subMinutes(mt_rand(5, 30)),
            'collected_at' => $status === 'requested' ? null : $at, 'due_at' => $at->copy()->setTimeFromTimeString(config('campus.rules.loan_return_time')),
            'returned_at' => $returned, 'handled_by' => $staffId]);

        return $this->at($loan, $loan->requested_at);
    }

    /** Bans that already ended or were lifted, so the Ended tab has history. */
    private function pastBans(array $students): void
    {
        foreach ([[0, 'booking_ban', 'Automatic: 3 no-shows within 30 days', 90, 'active'], [1, 'borrowing_ban', 'Automatic: 3 late or missing returns within 30 days', 75, 'active'],
            [2, 'booking_ban', 'Left Discussion Room 2 damaged after use', 20, 'lifted'], [4, 'booking_ban', 'Automatic: 3 no-shows within 30 days', 130, 'active']] as [$i, $type, $reason, $ago, $status]) {
            $r = Restriction::create(['user_id' => $students[$i * 5]->id, 'type' => $type, 'reason' => $reason,
                'start_date' => $this->daysAgo($ago)->toDateString(), 'end_date' => $this->daysAgo($ago - 7)->toDateString(), 'status' => $status]);
            $this->at($r, $this->daysAgo($ago, '20:15'));
        }
    }

    private function shuffle(array $items): array
    {
        $items = array_values($items);
        for ($i = count($items) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }

        return $items;
    }
}
