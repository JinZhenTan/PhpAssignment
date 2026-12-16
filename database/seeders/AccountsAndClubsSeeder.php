<?php

/*
 * Modules 1 and 2: User and Role Management, Club Management
 * Author: Ng Shao Kang (Member A)
 *
 * Story: Student Affairs installs the system and creates staff accounts. Students
 * self-register. Four students each apply to found a club; Student Affairs approves
 * and the founder becomes president. Members join, presidents appoint posts,
 * and graduating presidents hand over (one did not, so the club needs a president).
 */

namespace Database\Seeders;

use App\Models\Club;
use App\Models\ClubAnnouncement;
use App\Models\ClubMembership;
use App\Models\User;
use App\Patterns\FactoryMethod\UserProfileFactory;
use Database\Seeders\Concerns\SeedsStory;
use Illuminate\Database\Seeder;

class AccountsAndClubsSeeder extends Seeder
{
    use SeedsStory;

    public function run(): void
    {
        $pw = DatabaseSeeder::DEMO_PASSWORD;

        // 1. Install: the Student Affairs administrator (also has a staff profile).
        $admin = UserProfileFactory::for('admin')->createAccount([
            'name' => 'Rachel Ooi', 'email' => 'rachel.ooi@tarc.edu.my', 'password' => $pw, 'phone' => '04-899 5230',
            'staff_no' => 'S0101', 'department' => 'Division of Student Affairs', 'position' => 'Student Affairs Officer',
        ]);
        $this->at($admin, $this->daysAgo(700));

        // 2. Admin creates staff accounts: one facilities officer and three lecturers who advise clubs.
        $staff = [
            ['Siti Nurhaliza', 'siti.nurhaliza', 'S1042', User::FACILITIES_DEPARTMENT, 'Facilities Officer'],
            ['Lee Chong Hao', 'lee.chonghao', 'S0877', 'Faculty of Computing and Information Technology', 'Lecturer'],
            ['Yeoh Siew Lan', 'yeoh.siewlan', 'S0655', 'Faculty of Computing and Information Technology', 'Senior Lecturer'],
            ['Kavitha Raj', 'kavitha.raj', 'S0912', 'Faculty of Accountancy, Finance and Business', 'Lecturer'],
        ];
        foreach ($staff as $i => [$name, $mail, $no, $dept, $pos]) {
            $u = UserProfileFactory::for('staff')->createAccount([
                'name' => $name, 'email' => "$mail@tarc.edu.my", 'password' => $pw,
                'staff_no' => $no, 'department' => $dept, 'position' => $pos,
            ]);
            $this->at($u, $this->daysAgo(690 - $i));
        }

        // 3. Students register over time (name, email, student no, programme, year, registered days ago).
        $students = [
            ['Lim Jia Wen', 'lim.jiawen', '22WMR00315', 'RSD', 3, 690],
            ['Goh Kah Wai', 'goh.kahwai', '22WMR00788', 'RIS', 3, 688],
            ['Ong Zi Xuan', 'ong.zixuan', '24WMR03877', 'RSD', 2, 660],
            ['Tan Mei Ling', 'tan.meiling', '24WMR02871', 'RSD', 3, 680],
            ['Aiman Rahman', 'aiman.rahman', '24WMR01234', 'RSD', 2, 670],
            ['Arjun Nair', 'arjun.nair', '24WMR03310', 'RDS', 2, 640],
            ['Lim Wei Jie', 'lim.weijie', '23WMR01540', 'RIS', 3, 650],
            ['Priya Menon', 'priya.menon', '24WMR04415', 'RIT', 2, 400],
            ['Kavin Raj', 'kavin.raj', '24WMR04120', 'RSD', 2, 380],
            ['Chong Kai Xuan', 'chong.kaixuan', '25WMR00457', 'RSD', 1, 560],
            ['Farah Aziz', 'farah.aziz', '25WMR01102', 'RIS', 1, 520],
            ['Wong Jia Hui', 'wong.jiahui', '25WMR01988', 'RDS', 1, 460],
            ['Hafiz Ismail', 'hafiz.ismail', '25WMR02240', 'RSD', 1, 430],
            ['Nur Syafiqah', 'nur.syafiqah', '25WMR02655', 'RIS', 1, 90],
            ['Daniel Teoh', 'daniel.teoh', '25WMR03011', 'RDS', 1, 80],
            ['Siew Hui Min', 'siew.huimin', '25WMR03140', 'RSW', 1, 75],
        ];
        foreach ($students as [$name, $mail, $no, $prog, $year, $ago]) {
            $u = UserProfileFactory::for('student')->createAccount([
                'name' => $name, 'email' => "$mail@student.tarc.edu.my", 'password' => $pw,
                'student_no' => $no, 'programme' => $prog, 'year_of_study' => $year,
                'tutorial_group' => 'G'.random_int(1, 6), 'phone' => '01'.random_int(2, 9).'-'.random_int(100, 999).' '.random_int(1000, 9999),
            ]);
            $this->at($u, $this->daysAgo($ago));
        }

        // 4. Clubs: founder applies, admin approves, founder becomes president.
        $badminton = $this->foundClub('Badminton Club', 'Weekly training and friendlies in the Dewan courts.', 'lim.jiawen', 'lee.chonghao', 665);
        $computing = $this->foundClub('Computer Society', 'Coding nights, workshops and hackathons.', 'ong.zixuan', 'yeoh.siewlan', 640);
        $pingpong  = $this->foundClub('Ping Pong Club', 'Weekly practice in the Club House table tennis room.', 'goh.kahwai', 'lee.chonghao', 635);
        $rotaract  = $this->foundClub('Rotaract Club', 'Community service around Penang.', 'priya.menon', 'kavitha.raj', 340);

        // 5. Students join; presidents approve; posts appointed.
        $this->join($badminton, ['tan.meiling' => 650, 'aiman.rahman' => 640, 'arjun.nair' => 600, 'lim.weijie' => 590, 'chong.kaixuan' => 520, 'farah.aziz' => 500, 'wong.jiahui' => 420, 'hafiz.ismail' => 400]);
        $this->join($computing, ['aiman.rahman' => 600, 'tan.meiling' => 590, 'kavin.raj' => 350, 'daniel.teoh' => 60]);
        $this->join($pingpong, ['lim.weijie' => 620, 'farah.aziz' => 480]);
        $this->join($rotaract, ['farah.aziz' => 330, 'siew.huimin' => 60]);
        $this->appoint($badminton, 'arjun.nair', 'secretary');
        $this->appoint($badminton, 'chong.kaixuan', 'treasurer');
        $this->appoint($computing, 'kavin.raj', 'secretary');

        // 6. Handover: Lim Jia Wen graduated and handed the presidency to Tan Mei Ling.
        $this->appoint($badminton, 'lim.jiawen', 'member');
        $this->appoint($badminton, 'tan.meiling', 'president');
        $this->user('lim.jiawen')->update(['status' => 'inactive']);

        // 7. Goh Kah Wai graduated without handing over: Ping Pong Club now needs admin to appoint a president.
        $this->appoint($pingpong, 'goh.kahwai', 'member');
        $this->user('goh.kahwai')->update(['status' => 'inactive']);

        // 8. Open requests waiting on decisions.
        foreach (['nur.syafiqah' => 2, 'daniel.teoh' => 3, 'kavin.raj' => 5] as $mail => $ago) {
            $this->at(ClubMembership::create(['club_id' => $badminton->id, 'student_id' => $this->user($mail)->id, 'status' => 'pending']), $this->daysAgo($ago));
        }
        $this->at(ClubMembership::create(['club_id' => $rotaract->id, 'student_id' => $this->user('aiman.rahman')->id, 'status' => 'pending']), $this->daysAgo(2));
        $this->at(ClubMembership::create(['club_id' => $badminton->id, 'student_id' => $this->user('siew.huimin')->id, 'status' => 'rejected']), $this->daysAgo(40));

        // 8b. Announcements the committees sent to their members.
        foreach ([
            [$badminton, 'tan.meiling', 'Training moves to Friday this week', "The Dewan courts are booked for an exam briefing on Wednesday, so training moves to Friday 6 pm, same courts.\nBring your own shuttlecocks if you have them.", 3],
            [$badminton, 'tan.meiling', 'Inter-varsity friendly squad', 'We are picking eight players for the friendly in January. Come to Friday training if you want a place.', 9],
            [$computing, 'ong.zixuan', 'Hackathon teams open', 'Form teams of up to four for the Hackathon Briefing. Tell any committee member your team name before the event.', 4],
        ] as [$club, $author, $title, $body, $ago]) {
            $this->at(ClubAnnouncement::create(['club_id' => $club->id, 'author_id' => $this->user($author)->id, 'title' => $title, 'body' => $body]), $this->daysAgo($ago, '18:30'));
        }

        // 9. A new club application waiting for Student Affairs.
        $photo = Club::create(['name' => 'Photography Club', 'description' => 'Monthly photo walks around George Town and editing workshops.',
            'advisor_id' => $this->user('kavitha.raj')->id, 'status' => 'pending']);
        $this->at($photo, $this->daysAgo(1));
        ClubMembership::create(['club_id' => $photo->id, 'student_id' => $this->user('aiman.rahman')->id, 'position' => 'president', 'status' => 'pending']);
        // Founding members named on the application; they join when Student Affairs approves.
        foreach (['siew.huimin', 'daniel.teoh', 'nur.syafiqah', 'arjun.nair'] as $mail) {
            ClubMembership::create(['club_id' => $photo->id, 'student_id' => $this->user($mail)->id, 'position' => 'member', 'status' => 'pending']);
        }
    }

    private function foundClub(string $name, string $desc, string $founder, string $advisor, int $approvedDaysAgo): Club
    {
        $club = Club::create(['name' => $name, 'description' => $desc, 'advisor_id' => $this->user($advisor)->id, 'status' => 'approved']);
        $this->at($club, $this->daysAgo($approvedDaysAgo + 7));
        ClubMembership::create(['club_id' => $club->id, 'student_id' => $this->user($founder)->id,
            'position' => 'president', 'status' => 'approved', 'joined_at' => $this->daysAgo($approvedDaysAgo)]);

        return $club;
    }

    private function join(Club $club, array $members): void
    {
        foreach ($members as $mail => $ago) {
            ClubMembership::create(['club_id' => $club->id, 'student_id' => $this->user($mail)->id,
                'position' => 'member', 'status' => 'approved', 'joined_at' => $this->daysAgo($ago)]);
        }
    }

    private function appoint(Club $club, string $mail, string $position): void
    {
        ClubMembership::where('club_id', $club->id)->where('student_id', $this->user($mail)->id)->update(['position' => $position]);
    }
}
