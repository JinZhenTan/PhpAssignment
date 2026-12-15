<?php

/*
 * Automated tests: the four design patterns on their own.
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 * Factory Method (accounts), State (bookings), Observer (event activity) and Strategy (loan policies).
 */

namespace Tests\Unit;

use App\Models\Attendance;
use App\Models\Booking;
use App\Models\MeritRecord;
use App\Models\Staff;
use App\Models\Student;
use App\Patterns\FactoryMethod\AdminProfileFactory;
use App\Patterns\FactoryMethod\StaffProfileFactory;
use App\Patterns\FactoryMethod\StudentProfileFactory;
use App\Patterns\FactoryMethod\UserProfile;
use App\Patterns\FactoryMethod\UserProfileFactory;
use App\Patterns\Observer\EventActivity;
use App\Patterns\Observer\MeritAwardObserver;
use App\Patterns\State\InvalidBookingTransition;
use App\Patterns\State\PendingState;
use Tests\TestCase;

class DesignPatternsTest extends TestCase
{
    // ---------- Factory Method (Member A) ----------

    public function test_the_factory_picks_the_creator_for_each_account_type(): void
    {
        $this->assertInstanceOf(StudentProfileFactory::class, UserProfileFactory::for('student'));
        $this->assertInstanceOf(StaffProfileFactory::class, UserProfileFactory::for('staff'));
        $this->assertInstanceOf(AdminProfileFactory::class, UserProfileFactory::for('admin'));
        $this->expectException(\InvalidArgumentException::class);
        UserProfileFactory::for('hacker');
    }

    public function test_each_creator_builds_the_right_profile(): void
    {
        $student = UserProfileFactory::for('student')->createAccount(['name' => 'S', 'email' => 'S.New@student.tarc.edu.my', 'password' => 'abc12345',
            'student_no' => '25PMR07777', 'programme' => 'RSD', 'year_of_study' => 1]);
        $this->assertSame('student', $student->role);
        $this->assertSame('s.new@student.tarc.edu.my', $student->email);
        $this->assertInstanceOf(Student::class, $student->student);
        $this->assertInstanceOf(UserProfile::class, $student->student);
        $this->assertStringContainsString('25PMR07777', $student->student->identityLine());
        $this->assertNull($student->staff);

        $staff = UserProfileFactory::for('staff')->createAccount(['name' => 'T', 'email' => 't.new@tarc.edu.my', 'password' => 'abc12345', 'staff_no' => 'S7777', 'department' => 'Library']);
        $this->assertSame('staff', $staff->role);
        $this->assertInstanceOf(Staff::class, $staff->staff);
        $this->assertNull($staff->student);

        $admin = UserProfileFactory::for('admin')->createAccount(['name' => 'A', 'email' => 'a.new@tarc.edu.my', 'password' => 'abc12345', 'staff_no' => 'S7778', 'department' => 'Student Affairs']);
        $this->assertSame('admin', $admin->role);
        $this->assertInstanceOf(Staff::class, $admin->staff);
    }

    public function test_a_failed_profile_leaves_no_half_made_account(): void
    {
        $before = \App\Models\User::count();
        try {
            UserProfileFactory::for('student')->createAccount(['name' => 'X', 'email' => 'x@student.tarc.edu.my', 'password' => 'abc12345',
                'student_no' => $this->user('aiman.rahman')->student->student_no, 'programme' => 'RSD', 'year_of_study' => 1]); // duplicate student number
        } catch (\Throwable) {
        }
        $this->assertSame($before, \App\Models\User::count());
    }

    // ---------- State (Member B) ----------

    public function test_each_booking_state_lists_what_can_happen_next(): void
    {
        $b = new Booking(['status' => 'pending']);
        $this->assertInstanceOf(PendingState::class, $b->state());
        $expect = [
            'pending'    => ['approve' => true, 'reject' => true, 'checkIn' => false],
            'confirmed'  => ['approve' => false, 'cancel' => true, 'checkIn' => true],
            'checked_in' => ['cancel' => false, 'checkIn' => false],
            'no_show'    => ['cancel' => false, 'checkIn' => false],
            'cancelled'  => ['cancel' => false, 'approve' => false],
            'rejected'   => ['approve' => false, 'cancel' => false],
        ];
        foreach ($expect as $status => $actions) {
            $b->status = $status;
            foreach ($actions as $action => $allowed) {
                $this->assertSame($allowed, $b->can($action), "{$status} can {$action}");
            }
        }
    }

    public function test_pending_to_confirmed_to_checked_in(): void
    {
        $this->travelTo(today()->setTime(9, 0));
        $u = $this->freeStudents()->first();
        $b = $this->booking($u, $this->facility(), today()->setTime(9, 10), 1, 'pending');
        $b->approve($this->user('siti.nurhaliza')->id);
        $this->assertSame('confirmed', $b->fresh()->status);
        $b->fresh()->checkIn();
        $this->assertSame('checked_in', $b->fresh()->status);
        $this->expectException(InvalidBookingTransition::class);
        $b->fresh()->cancel();
    }

    public function test_cancelling_a_booking_drops_its_uncollected_loan(): void
    {
        $this->travelTo(today()->setTime(10, 0));
        $u = $this->freeStudents(40)->first(fn ($s) => app(\App\Services\LoanService::class)->trackedInUse($s->id) === 0);
        $b = $this->booking($u, $this->facility(), today()->setTime(18, 0));
        $loan = app(\App\Services\LoanService::class)->request($u, [1 => 1], $b->id);
        $b->cancel();
        $this->assertSame('cancelled', $loan->fresh()->status);
    }

    // ---------- Observer (Member C) ----------

    public function test_the_standard_subject_runs_every_observer_once(): void
    {
        $this->travelTo(today()->setTime(9, 45));
        $event = $this->event(1, today()->setTime(10, 0), ['merit_points' => 2]);
        $s = $this->freeStudents()->first();
        $reg = $this->register($event, $s);
        $att = Attendance::create(['registration_id' => $reg->id, 'check_in_time' => now(), 'scanned_by' => $this->user('arjun.nair')->id]);
        $outcomes = EventActivity::standard()->announce(EventActivity::ATTENDANCE_RECORDED, $att);
        $this->assertSame(1, MeritRecord::where('attendance_id', $att->id)->count());
        $this->assertContains('2 merit points awarded.', $outcomes);
        $this->assertSame('Attendance recorded', $this->notices($s)->last()['title']);
        // Announcing again does not pay twice
        EventActivity::standard()->announce(EventActivity::ATTENDANCE_RECORDED, $att);
        $this->assertSame(1, MeritRecord::where('attendance_id', $att->id)->count());
    }

    public function test_a_detached_observer_is_not_told(): void
    {
        $this->travelTo(today()->setTime(9, 45));
        $event = $this->event(1, today()->setTime(10, 0));
        $reg = $this->register($event, $this->freeStudents()->first());
        $att = Attendance::create(['registration_id' => $reg->id, 'check_in_time' => now(), 'scanned_by' => $this->user('arjun.nair')->id]);
        $subject = new EventActivity();
        $merit = new MeritAwardObserver();
        $subject->attach($merit);
        $subject->detach($merit);
        $this->assertSame([], $subject->announce(EventActivity::ATTENDANCE_RECORDED, $att));
        $this->assertSame(0, MeritRecord::where('attendance_id', $att->id)->count());
    }

    public function test_observers_ignore_activity_that_is_not_theirs(): void
    {
        $event = $this->event();
        $reg = $this->register($event, $this->freeStudents()->first());
        $subject = new EventActivity();
        $subject->attach(new MeritAwardObserver());
        $this->assertSame([], $subject->announce(EventActivity::REGISTRATION_CANCELLED, $reg));
    }
}
