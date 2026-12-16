<?php

/*
 * Automated tests: Module 1, User and Access Management.
 * Author: Ng Shao Kang (Member A)
 * Sign in and out, student sign-up (Factory Method), profile and password, password reset,
 * staff accounts, user records and deactivation, and bans.
 */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Restriction;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class UserAccountsTest extends TestCase
{
    private function signUp(array $over = []): array
    {
        return $over + [
            'name' => 'Test Student', 'email' => 'test.student@student.tarc.edu.my', 'student_no' => '25PMR09999',
            'programme' => 'RSD', 'year_of_study' => 2, 'phone' => '012-345 6789',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ];
    }

    public function test_sign_in_with_the_demo_password_then_sign_out(): void
    {
        $this->post('/login', ['email' => 'Aiman.Rahman@student.tarc.edu.my', 'password' => DatabaseSeeder::DEMO_PASSWORD])->assertRedirect('/');
        $this->assertAuthenticatedAs($this->user('aiman.rahman'));
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_a_wrong_password_or_inactive_account_cannot_sign_in(): void
    {
        $this->post('/login', ['email' => 'aiman.rahman@student.tarc.edu.my', 'password' => 'wrong-pass1'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->user('aiman.rahman')->update(['status' => 'inactive']);
        $this->post('/login', ['email' => 'aiman.rahman@student.tarc.edu.my', 'password' => DatabaseSeeder::DEMO_PASSWORD])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_sign_in_locks_after_five_failures(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'aiman.rahman@student.tarc.edu.my', 'password' => 'wrong-pass1']);
        }
        $res = $this->post('/login', ['email' => 'aiman.rahman@student.tarc.edu.my', 'password' => DatabaseSeeder::DEMO_PASSWORD]);
        $res->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_a_student_signs_up_and_the_factory_builds_the_student_profile(): void
    {
        $this->post('/register', $this->signUp())->assertRedirect('/');
        $u = User::where('email', 'test.student@student.tarc.edu.my')->firstOrFail();
        $this->assertAuthenticatedAs($u);
        $this->assertSame('student', $u->role);
        $this->assertSame('25PMR09999', $u->student->student_no);
        $this->assertTrue(Hash::check('secret123', $u->password));
    }

    public function test_sign_up_rules(): void
    {
        $this->post('/register', $this->signUp(['email' => 'someone@gmail.com']))->assertSessionHasErrors('email');
        $this->post('/register', $this->signUp(['student_no' => '1234']))->assertSessionHasErrors('student_no');
        $this->post('/register', $this->signUp(['password' => 'short1', 'password_confirmation' => 'short1']))->assertSessionHasErrors('password');
        $this->post('/register', $this->signUp(['password' => 'lettersonly', 'password_confirmation' => 'lettersonly']))->assertSessionHasErrors('password');
        $this->post('/register', $this->signUp(['password_confirmation' => 'different1']))->assertSessionHasErrors('password');
        $this->post('/register', $this->signUp(['year_of_study' => 7]))->assertSessionHasErrors('year_of_study');
        $this->post('/register', $this->signUp(['programme' => 'XXX']))->assertSessionHasErrors('programme');
        $taken = $this->user('aiman.rahman');
        $this->post('/register', $this->signUp(['email' => $taken->email]))->assertSessionHasErrors('email');
        $this->post('/register', $this->signUp(['student_no' => $taken->student->student_no]))->assertSessionHasErrors('student_no');
        $this->assertGuest();
    }

    public function test_sign_up_cannot_set_its_own_role(): void
    {
        $this->post('/register', $this->signUp(['role' => 'admin', 'status' => 'active']));
        $this->assertSame('student', User::where('email', 'test.student@student.tarc.edu.my')->value('role'));
    }

    public function test_profile_phone_and_password_change(): void
    {
        $u = $this->user('aiman.rahman');
        $this->as($u)->put('/profile', ['phone' => '011-222 3333'])->assertSessionHas('status');
        $this->assertSame('011-222 3333', $u->fresh()->phone);
        $this->as($u)->put('/profile', ['phone' => 'abc'])->assertSessionHasErrors('phone');
        // Wrong current password, then a correct change
        $this->as($u)->put('/profile', ['current_password' => 'nope', 'password' => 'newpass99', 'password_confirmation' => 'newpass99'])->assertSessionHasErrors('current_password');
        $this->as($u)->put('/profile', ['password' => 'newpass99', 'password_confirmation' => 'newpass99'])->assertSessionHasErrors('current_password');
        $oldToken = $u->fresh()->remember_token;
        DB::table('sessions')->insert(['id' => 'other-device', 'user_id' => $u->id, 'ip_address' => '1.2.3.4', 'user_agent' => 'x', 'payload' => '', 'last_activity' => time()]);
        $this->as($u)->put('/profile', ['current_password' => DatabaseSeeder::DEMO_PASSWORD, 'password' => 'newpass99', 'password_confirmation' => 'newpass99'])->assertSessionHas('status');
        $this->assertTrue(Hash::check('newpass99', $u->fresh()->password));
        $this->assertNotSame($oldToken, $u->fresh()->remember_token);
        $this->assertFalse(DB::table('sessions')->where('id', 'other-device')->exists());
    }

    public function test_profile_cannot_change_role_name_or_email(): void
    {
        $u = $this->user('aiman.rahman');
        $this->as($u)->put('/profile', ['phone' => '011-222 3333', 'role' => 'admin', 'email' => 'x@tarc.edu.my', 'name' => 'Hacker']);
        $u->refresh();
        $this->assertSame('student', $u->role);
        $this->assertStringEndsWith('@student.tarc.edu.my', $u->email);
        $this->assertNotSame('Hacker', $u->name);
    }

    public function test_password_reset_by_email_link(): void
    {
        Notification::fake();
        $u = $this->user('aiman.rahman');
        $this->post('/forgot-password', ['email' => $u->email])->assertSessionHas('status');
        $this->post('/forgot-password', ['email' => 'nobody@student.tarc.edu.my'])->assertSessionHas('status'); // same answer: no account probing
        $token = null;
        Notification::assertSentTo($u, ResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });
        DB::table('sessions')->insert(['id' => 'old-device', 'user_id' => $u->id, 'ip_address' => '1.2.3.4', 'user_agent' => 'x', 'payload' => '', 'last_activity' => time()]);
        $this->get('/reset-password/'.$token.'?email='.urlencode($u->email))->assertOk();
        $this->post('/reset-password', ['token' => 'bad', 'email' => $u->email, 'password' => 'brandnew1', 'password_confirmation' => 'brandnew1'])->assertSessionHasErrors('email');
        $this->post('/reset-password', ['token' => $token, 'email' => $u->email, 'password' => 'brandnew1', 'password_confirmation' => 'brandnew1'])->assertRedirect('/login');
        $this->assertTrue(Hash::check('brandnew1', $u->fresh()->password));
        $this->assertFalse(DB::table('sessions')->where('id', 'old-device')->exists());
    }

    public function test_admin_creates_a_staff_account_with_the_staff_factory(): void
    {
        $data = ['type' => 'staff', 'name' => 'New Staff', 'email' => 'new.staff@tarc.edu.my', 'staff_no' => 'S9999', 'department' => User::FACILITIES_DEPARTMENT, 'position' => 'Officer'];
        $this->as('rachel.ooi')->post('/users', $data)->assertRedirect();
        $u = User::where('email', 'new.staff@tarc.edu.my')->firstOrFail();
        $this->assertSame('staff', $u->role);
        $this->assertSame('S9999', $u->staff->staff_no);
        $this->assertTrue($u->isFacilityStaff());
        $this->as('rachel.ooi')->post('/users', ['email' => 'x@gmail.com', 'staff_no' => 'S9998'] + $data)->assertSessionHasErrors('email');
        $this->as('rachel.ooi')->post('/users', ['email' => 'other@tarc.edu.my'] + $data)->assertSessionHasErrors('staff_no');
        $this->as('rachel.ooi')->post('/users', ['type' => 'student', 'email' => 'z@tarc.edu.my', 'staff_no' => 'S9997'] + $data)->assertSessionHasErrors('type');
    }

    public function test_admin_sends_a_reset_link(): void
    {
        Notification::fake();
        $u = $this->user('aiman.rahman');
        $this->as('rachel.ooi')->post("/users/{$u->id}/reset")->assertSessionHas('status');
        Notification::assertSentTo($u, ResetPassword::class);
    }

    public function test_user_list_search_filters_and_csv(): void
    {
        $this->as('rachel.ooi')->get('/users?q=aiman')->assertOk()->assertSee('Aiman');
        $this->as('rachel.ooi')->get('/users?role=staff')->assertOk()->assertDontSee('aiman.rahman@student');
        $csv = $this->as('rachel.ooi')->get('/users?format=csv');
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', $csv->headers->get('Content-Type'));
        $body = $csv->streamedContent();
        $this->assertStringContainsString('aiman.rahman@student.tarc.edu.my', $body);
        $this->assertStringNotContainsStringIgnoringCase('$2y$', $body);
    }

    public function test_admin_edits_a_user_and_cannot_switch_student_to_staff(): void
    {
        $u = $this->user('aiman.rahman');
        $base = ['name' => 'Aiman R.', 'email' => $u->email, 'phone' => '', 'role' => 'student', 'status' => 'active', 'student_no' => $u->student->student_no, 'programme' => 'RSD', 'year_of_study' => 3];
        $this->as('rachel.ooi')->put("/users/{$u->id}", $base)->assertSessionHas('status');
        $this->assertSame('Aiman R.', $u->fresh()->name);
        $this->assertSame(3, $u->student->fresh()->year_of_study);
        $this->as('rachel.ooi')->put("/users/{$u->id}", ['role' => 'staff'] + $base)->assertSessionHasErrors('role');
        $this->assertSame('student', $u->fresh()->role);
    }

    public function test_deactivating_a_student_releases_their_future_bookings_and_places(): void
    {
        $u = $this->freeStudents()->first();
        $court = $this->facility();
        $b = $this->booking($u, $court, $this->freeSlot($court));
        $event = $this->event();
        $reg = $this->register($event, $u);
        $base = ['name' => $u->name, 'email' => $u->email, 'role' => 'student', 'status' => 'inactive', 'student_no' => $u->student->student_no];
        $this->as('rachel.ooi')->put("/users/{$u->id}", $base)->assertSessionHas('status');
        $this->assertSame('inactive', $u->fresh()->status);
        $this->assertSame('cancelled', $b->fresh()->status);
        $this->assertSame('cancelled', $reg->fresh()->status);
    }

    public function test_a_president_cannot_be_deactivated(): void
    {
        $president = User::whereHas('student.memberships', fn ($q) => $q->where('position', 'president')->where('status', 'approved'))->firstOrFail();
        $this->as('rachel.ooi')->put("/users/{$president->id}", ['name' => $president->name, 'email' => $president->email, 'role' => 'student', 'status' => 'inactive', 'student_no' => $president->student->student_no])
            ->assertSessionHasErrors('status');
        $this->assertSame('active', $president->fresh()->status);
    }

    public function test_an_advisor_cannot_be_deactivated_while_advising_a_club(): void
    {
        $advisor = $this->user('lee.chonghao');
        $this->as('rachel.ooi')->put("/users/{$advisor->id}", ['name' => $advisor->name, 'email' => $advisor->email, 'role' => 'staff', 'status' => 'inactive', 'staff_no' => $advisor->staff->staff_no])
            ->assertSessionHasErrors('status');
        $this->assertStringContainsString('advis', session('errors')->first('status'));
        $this->assertSame('active', $advisor->fresh()->status);
    }

    public function test_deactivating_a_committee_member_vacates_their_post(): void
    {
        $secretary = $this->user('arjun.nair');
        $this->as('rachel.ooi')->put("/users/{$secretary->id}", ['name' => $secretary->name, 'email' => $secretary->email, 'role' => 'student', 'status' => 'inactive', 'student_no' => $secretary->student->student_no])
            ->assertSessionHas('status');
        $this->assertSame('inactive', $secretary->fresh()->status);
        $this->assertSame(0, \App\Models\ClubMembership::where('student_id', $secretary->id)->where('position', '!=', 'member')->count());
    }

    public function test_admin_bans_and_lifts_with_notices(): void
    {
        $u = $this->freeStudents()->first();
        $this->as('rachel.ooi')->post('/bans', ['user_id' => $u->id, 'type' => 'booking_ban', 'reason' => 'Misuse of court', 'days' => 5])->assertSessionHas('status');
        $ban = Restriction::where('user_id', $u->id)->latest('id')->firstOrFail();
        $this->assertSame(today()->addDays(5)->toDateString(), $ban->end_date->toDateString());
        $this->assertTrue($u->hasActiveBan('booking_ban'));
        $this->assertSame('Booking is stopped', $this->notices($u)->last()['title']);
        // Twice, a staff account, too many days: refused
        $this->as('rachel.ooi')->post('/bans', ['user_id' => $u->id, 'type' => 'booking_ban', 'reason' => 'x', 'days' => 5])->assertSessionHasErrors('user_id');
        $this->as('rachel.ooi')->post('/bans', ['user_id' => $this->user('rachel.ooi')->id, 'type' => 'booking_ban', 'reason' => 'x', 'days' => 5])->assertSessionHasErrors('user_id');
        $this->as('rachel.ooi')->post('/bans', ['user_id' => $u->id, 'type' => 'borrowing_ban', 'reason' => 'x', 'days' => 999])->assertSessionHasErrors('days');
        // Lift needs a reason, then the ban stops
        $this->as('rachel.ooi')->post("/bans/{$ban->id}/lift", [])->assertSessionHasErrors('reason');
        $this->as('rachel.ooi')->post("/bans/{$ban->id}/lift", ['reason' => 'Appeal accepted'])->assertSessionHas('status');
        $this->assertFalse($u->fresh()->hasActiveBan('booking_ban'));
        $this->assertTrue($this->notices($u)->contains(fn ($n) => str_contains(strtolower($n['title']), 'lifted')));
        $this->as('rachel.ooi')->post("/bans/{$ban->id}/lift", ['reason' => 'Again'])->assertStatus(409);
    }

    public function test_a_banned_student_cannot_book(): void
    {
        $u = $this->freeStudents()->first();
        Restriction::create(['user_id' => $u->id, 'type' => 'booking_ban', 'status' => 'active', 'reason' => 'Test ban', 'start_date' => today(), 'end_date' => today()->addDays(3)]);
        $court = $this->facility();
        $slot = $this->freeSlot($court);
        $this->as($u)->post("/facilities/{$court->id}/book", ['date' => $slot->toDateString(), 'start' => $slot->format('H:i'), 'hours' => 1])->assertSessionHasErrors('booking');
        $this->assertSame(0, Booking::where('student_id', $u->id)->where('start_datetime', $slot)->count());
    }

    public function test_user_page_shows_merit_and_loans_from_the_services(): void
    {
        $u = $this->user('tan.meiling');
        $this->as('rachel.ooi')->get("/users/{$u->id}")->assertOk()->assertSee($u->student->student_no)->assertDontSee('service is not answering');
    }

    public function test_an_admin_cannot_remove_their_own_admin_access(): void
    {
        $admin = $this->user('rachel.ooi');
        $base = ['name' => $admin->name, 'email' => $admin->email, 'role' => 'admin', 'status' => 'active', 'staff_no' => $admin->staff->staff_no];
        $this->as($admin)->put("/users/{$admin->id}", ['role' => 'staff'] + $base)->assertSessionHasErrors('role');
        $this->as($admin)->put("/users/{$admin->id}", ['status' => 'inactive'] + $base)->assertSessionHasErrors('role');
        $this->assertSame(['admin', 'active'], [$admin->fresh()->role, $admin->fresh()->status]);
        $this->as($admin)->put("/users/{$admin->id}", ['position' => 'Senior officer'] + $base)->assertSessionHas('status'); // other edits still work
    }
}
