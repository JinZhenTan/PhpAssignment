<?php

/*
 * Automated tests: Module 2, Club and Society Management.
 * Author: Ng Shao Kang (Member A)
 * Applying for a new club, Student Affairs' decision, joining and leaving, the committee's join
 * requests, positions, handover and removals, and Student Affairs' club records.
 */

namespace Tests\Feature;

use App\Models\Club;
use App\Models\ClubMembership;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Tests\TestCase;

class ClubsTest extends TestCase
{
    /** An ordinary member of the club whose account is active and who sits on no committee anywhere. */
    private function plainMember(int $clubId): ClubMembership
    {
        return ClubMembership::where('club_id', $clubId)->where('status', 'approved')->where('position', 'member')
            ->whereHas('student.user', fn ($q) => $q->where('status', 'active'))->orderBy('id')->get()
            ->first(fn ($m) => \App\Http\Controllers\Clubs\CommitteeController::committeeElsewhere($m) === null)
            ?? ClubMembership::create(['club_id' => $clubId, 'student_id' => $this->freeStudents(1, notInClub: $clubId)->first()->id, 'position' => 'member', 'status' => 'approved', 'joined_at' => now()]);
    }

    private function membership(int $clubId, string $handle): ClubMembership
    {
        return ClubMembership::where('club_id', $clubId)->where('student_id', $this->user($handle)->id)->firstOrFail();
    }

    public function test_a_student_applies_for_a_new_club(): void
    {
        $founder = $this->freeStudents(1)->first();
        $others = $this->freeStudents(6)->slice(1)->map(fn ($u) => $u->student->student_no);
        $form = ['name' => 'Robotics Club', 'description' => 'Build robots.', 'advisor_id' => $this->user('lee.chonghao')->id];

        $this->as($founder)->post('/clubs', $form + ['members' => $others->take(2)->implode(', ')])->assertSessionHasErrors('members'); // too few
        $this->as($founder)->post('/clubs', $form + ['members' => '99ZZZ99999'])->assertSessionHasErrors('members'); // unknown id
        $this->as($founder)->post('/clubs', ['name' => 'Badminton Club'] + $form + ['members' => $others->implode(' ')])->assertSessionHasErrors('name'); // taken

        $this->as($founder)->post('/clubs', $form + ['members' => strtolower($others->implode("\n"))])->assertRedirect('/clubs');
        $club = Club::where('name', 'Robotics Club')->firstOrFail();
        $this->assertSame('pending', $club->status);
        $this->assertSame(6, $club->memberships()->count());
        $this->assertSame('president', $this->membership($club->id, strstr($founder->email, '@', true))->position);

        // A second application while one waits: refused
        $this->as($founder)->post('/clubs', ['name' => 'Another Club'] + $form + ['members' => $others->implode(' ')])->assertSessionHasErrors('name');
    }

    public function test_a_committee_member_cannot_found_another_club(): void
    {
        $others = $this->freeStudents(5)->map(fn ($u) => $u->student->student_no);
        $this->as('arjun.nair')->post('/clubs', ['name' => 'Robotics Club', 'description' => 'x', 'advisor_id' => $this->user('lee.chonghao')->id, 'members' => $others->implode(' ')])
            ->assertSessionHasErrors('name');
    }

    public function test_student_affairs_approves_and_rejects_applications(): void
    {
        $club = Club::where('status', 'pending')->firstOrFail();
        $founder = $club->memberships()->where('position', 'president')->value('student_id');
        $this->as('rachel.ooi')->post("/club-applications/{$club->id}", ['decision' => 'reject'])->assertSessionHasErrors('comment');
        $this->as('rachel.ooi')->post("/club-applications/{$club->id}", ['decision' => 'approve'])->assertRedirect('/club-applications');
        $this->assertSame('approved', $club->fresh()->status);
        $this->assertSame(0, $club->memberships()->where('status', '!=', 'approved')->count());
        $this->assertSame('Club approved', $this->notices($founder)->last()['title']);
        $this->as('rachel.ooi')->post("/club-applications/{$club->id}", ['decision' => 'approve'])->assertStatus(409);
    }

    public function test_a_rejected_application_tells_the_founder_why(): void
    {
        $club = Club::where('status', 'pending')->firstOrFail();
        $founder = $club->memberships()->where('position', 'president')->value('student_id');
        $this->as('rachel.ooi')->post("/club-applications/{$club->id}", ['decision' => 'reject', 'comment' => 'Duplicate of an existing club'])->assertRedirect();
        $this->assertSame('rejected', $club->fresh()->status);
        $this->assertStringContainsString('Duplicate of an existing club', $this->notices($founder)->last()['body']);
    }

    public function test_join_request_then_the_committee_decides(): void
    {
        $s = $this->freeStudents(1, notInClub: 1)->first();
        $this->as($s)->post('/clubs/1/join')->assertSessionHas('status');
        $this->as($s)->post('/clubs/1/join')->assertSessionHasErrors('club'); // twice
        $m = ClubMembership::where('club_id', 1)->where('student_id', $s->id)->firstOrFail();
        $this->assertSame('pending', $m->status);

        // The treasurer cannot decide; the secretary can
        $this->as('chong.kaixuan')->post("/committee/requests/{$m->id}", ['decision' => 'approve'])->assertStatus(403);
        $this->as('arjun.nair')->post("/committee/requests/{$m->id}", ['decision' => 'approve'])->assertSessionHas('status');
        $this->assertSame('approved', $m->fresh()->status);
        $this->assertSame('Welcome to Badminton Club', $this->notices($s)->last()['title']);
        $this->as('arjun.nair')->post("/committee/requests/{$m->id}", ['decision' => 'approve'])->assertStatus(409);
    }

    public function test_a_turned_down_student_waits_before_asking_again(): void
    {
        $s = $this->freeStudents(1, notInClub: 1)->first();
        $this->as($s)->post('/clubs/1/join');
        $m = ClubMembership::where('club_id', 1)->where('student_id', $s->id)->firstOrFail();
        $this->as('tan.meiling')->post("/committee/requests/{$m->id}", ['decision' => 'reject'])->assertSessionHas('status');
        $this->assertSame('Join request not accepted', $this->notices($s)->last()['title']);
        $this->as($s)->post('/clubs/1/join')->assertSessionHasErrors('club');
        $this->travel(31)->days();
        $this->as($s)->post('/clubs/1/join')->assertSessionHas('status');
        $this->assertSame('pending', $m->fresh()->status);
    }

    public function test_withdraw_and_leave(): void
    {
        $s = $this->freeStudents(1, notInClub: 1)->first();
        $this->as($s)->post('/clubs/1/join');
        $this->as($s)->post('/clubs/1/withdraw')->assertSessionHas('status');
        $this->assertFalse(ClubMembership::where('club_id', 1)->where('student_id', $s->id)->exists());

        $member = $this->plainMember(1);
        $this->as(User::find($member->student_id))->post('/clubs/1/leave')->assertSessionHas('status');
        $this->assertNull($member->fresh());
        $this->as('tan.meiling')->post('/clubs/1/leave')->assertSessionHasErrors('club'); // the president hands over first
    }

    public function test_cannot_join_a_club_that_is_not_open(): void
    {
        $s = $this->freeStudents()->first();
        foreach (Club::whereIn('status', ['pending', 'inactive', 'rejected'])->pluck('id') as $id) {
            $this->as($s)->post("/clubs/{$id}/join")->assertNotFound();
        }
    }

    public function test_the_president_changes_positions_and_hands_over(): void
    {
        $member = $this->plainMember(1);
        $old = $this->membership(1, 'arjun.nair');
        $this->as('arjun.nair')->post("/committee/positions/{$member->id}", ['position' => 'secretary'])->assertStatus(403); // only the president
        $this->as('tan.meiling')->post("/committee/positions/{$member->id}", ['position' => 'president'])->assertSessionHasErrors('position');
        $this->as('tan.meiling')->post("/committee/positions/{$member->id}", ['position' => 'secretary'])->assertSessionHas('status');
        $this->assertSame('secretary', $member->fresh()->position);
        $this->assertSame('member', $old->fresh()->position);
        $this->assertSame('New committee position', $this->notices($member->student_id)->last()['title']);

        $this->as('tan.meiling')->post('/committee/handover', ['membership_id' => $member->id, 'reason' => 'Graduating'])->assertRedirect('/clubs');
        $this->assertSame('president', $member->fresh()->position);
        $this->assertSame('member', $this->membership(1, 'tan.meiling')->position);
        $this->assertSame(1, ClubMembership::where('club_id', 1)->where('position', 'president')->count());
    }

    public function test_a_student_holds_one_committee_seat_at_a_time(): void
    {
        // ong.zixuan is president of Computer Society; make them a plain member of Badminton Club first
        $other = ClubMembership::create(['club_id' => 1, 'student_id' => $this->user('ong.zixuan')->id, 'position' => 'member', 'status' => 'approved', 'joined_at' => now()]);
        $this->as('tan.meiling')->post("/committee/positions/{$other->id}", ['position' => 'treasurer'])->assertSessionHasErrors('position');
        $this->as('tan.meiling')->post('/committee/handover', ['membership_id' => $other->id, 'reason' => 'Graduating'])->assertSessionHasErrors('membership_id');
        $this->as('rachel.ooi')->post('/admin/clubs/1/appoint', ['membership_id' => $other->id])->assertSessionHasErrors('membership_id');
        $this->assertSame('member', $other->fresh()->position);
        $this->as('tan.meiling')->from('/committee/positions')->followingRedirects()
            ->post("/committee/positions/{$other->id}", ['position' => 'treasurer'])->assertSee('one committee at a time');
    }

    public function test_the_president_can_vacate_a_committee_post(): void
    {
        $secretary = $this->membership(1, 'arjun.nair');
        $this->as('tan.meiling')->post("/committee/positions/{$secretary->id}", ['position' => 'member'])->assertSessionHas('status');
        $this->assertSame('member', $secretary->fresh()->position);
        $this->assertSame(0, ClubMembership::where('club_id', 1)->where('position', 'secretary')->count());
        $this->as('tan.meiling')->get('/committee/positions')->assertOk()->assertSee('Vacant');
        // Now an ordinary member, the former secretary can be removed
        $this->as('tan.meiling')->post("/committee/members/{$secretary->id}/remove", ['reason' => 'Left campus'])->assertSessionHas('status');
    }

    public function test_a_founder_who_took_a_seat_elsewhere_must_step_down_before_approval(): void
    {
        $club = Club::where('status', 'pending')->firstOrFail();
        $founder = $club->memberships()->where('position', 'president')->value('student_id');
        ClubMembership::where('student_id', $founder)->where('club_id', '!=', $club->id)->delete();
        ClubMembership::create(['club_id' => 1, 'student_id' => $founder, 'position' => 'treasurer', 'status' => 'approved', 'joined_at' => now()]);
        ClubMembership::where('club_id', 1)->where('position', 'treasurer')->where('student_id', '!=', $founder)->update(['position' => 'member']);
        $this->as('rachel.ooi')->post("/club-applications/{$club->id}", ['decision' => 'approve'])->assertSessionHasErrors('decision');
        $this->assertSame('pending', $club->fresh()->status);
        $this->assertSame(1, ClubMembership::where('student_id', $founder)->where('status', 'approved')->where('position', '!=', 'member')->count());
    }

    public function test_committee_cannot_touch_another_clubs_members(): void
    {
        $foreign = ClubMembership::where('club_id', 2)->where('position', 'member')->where('status', 'approved')->firstOrFail();
        $this->as('tan.meiling')->post("/committee/positions/{$foreign->id}", ['position' => 'secretary'])->assertNotFound();
        $this->as('tan.meiling')->post("/committee/members/{$foreign->id}/remove", ['reason' => 'x'])->assertNotFound();
        $pending = ClubMembership::where('club_id', '!=', 1)->where('status', 'pending')->whereHas('club', fn ($q) => $q->where('status', 'approved'))->firstOrFail();
        $this->as('tan.meiling')->post("/committee/requests/{$pending->id}", ['decision' => 'approve'])->assertNotFound();
        $this->assertSame('pending', $pending->fresh()->status);
    }

    public function test_the_committee_removes_a_member_with_a_reason(): void
    {
        $member = $this->plainMember(1);
        $this->as('tan.meiling')->post("/committee/members/{$member->id}/remove", [])->assertSessionHasErrors('reason');
        $this->as('chong.kaixuan')->post("/committee/members/{$member->id}/remove", ['reason' => 'x'])->assertStatus(403);
        $this->as('tan.meiling')->post("/committee/members/{$member->id}/remove", ['reason' => 'No longer attends'])->assertSessionHas('status');
        $this->assertNull($member->fresh());
        $this->assertStringContainsString('No longer attends', $this->notices($member->student_id)->last()['body']);
        // The secretary is not an ordinary member
        $this->as('tan.meiling')->post('/committee/members/'.$this->membership(1, 'arjun.nair')->id.'/remove', ['reason' => 'x'])->assertSessionHasErrors('member');
    }

    public function test_committee_pages_list_the_clubs_people(): void
    {
        $this->as('tan.meiling')->get('/committee/members')->assertOk()->assertSee('Arjun');
        $this->as('tan.meiling')->get('/committee/requests')->assertOk();
        $this->as('tan.meiling')->get('/committee/positions')->assertOk()->assertSee('Hand over the presidency');
        $this->as('arjun.nair')->get('/committee/positions')->assertOk()->assertDontSee('Hand over the presidency');
    }

    public function test_student_affairs_sets_a_club_inactive_and_its_events_are_called_off(): void
    {
        $event = $this->event(1);
        $s = $this->freeStudents()->first();
        $reg = $this->register($event, $s);
        $club = Club::find(1);
        $this->as('rachel.ooi')->put('/admin/clubs/1', ['name' => $club->name, 'description' => $club->description, 'advisor_id' => $club->advisor_id, 'status' => 'inactive'])->assertSessionHas('status');
        $this->assertSame('inactive', $club->fresh()->status);
        $this->assertSame('cancelled', $event->fresh()->status);
        $this->assertSame('cancelled', $event->venueBooking->fresh()->status);
        $this->assertSame('cancelled', $reg->fresh()->status);
        $this->assertSame(0, Event::where('club_id', 1)->whereIn('status', ['draft', 'pending', 'approved'])->where('start_datetime', '>', now())->count());
        $this->assertSame(0, ClubMembership::where('club_id', 1)->where('status', 'pending')->count());
        $this->assertTrue($this->notices($s)->contains(fn ($n) => str_contains($n['title'], 'cancelled')));
        $this->assertTrue($this->notices($this->user('tan.meiling'))->contains(fn ($n) => $n['title'] === 'Badminton Club is inactive'));
        // The committee pages close for an inactive club
        $this->as('tan.meiling')->get('/committee/members')->assertStatus(403);
    }

    public function test_student_affairs_appoints_a_president(): void
    {
        $club = Club::find(3); // seeded without a committee
        $m = $this->plainMember(3);
        $this->as('rachel.ooi')->post('/admin/clubs/3/appoint', ['membership_id' => $m->id])->assertSessionHas('status');
        $this->assertSame('president', $m->fresh()->position);
        $this->assertSame('You are now president', $this->notices($m->student_id)->last()['title']);
        $this->as('rachel.ooi')->post('/admin/clubs/3/appoint', ['membership_id' => 999999])->assertNotFound();
    }

    public function test_club_page_shows_the_right_action(): void
    {
        $member = User::find($this->plainMember(1)->student_id);
        $this->as($member)->get('/clubs/1')->assertOk()->assertSee('Leave');
        $this->as('tan.meiling')->get('/clubs/1')->assertOk()->assertSee('Manage');
        $outsider = $this->freeStudents(1, notInClub: 1)->first();
        $this->as($outsider)->get('/clubs/1')->assertOk()->assertSee('Ask to join');
        $this->as('rachel.ooi')->get('/clubs/1')->assertOk()->assertDontSee('Ask to join');
        $this->as($outsider)->get('/clubs/17')->assertNotFound(); // students do not see rejected or pending clubs
        $this->as($outsider)->get('/clubs/5')->assertNotFound();
        $this->as('rachel.ooi')->get('/clubs/17')->assertOk();
    }
}
