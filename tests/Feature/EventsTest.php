<?php

/*
 * Automated tests: Module 5, Event Management, and Module 6, Registration, Attendance and Merit.
 * Author: Tang Jun Ping (Member C)
 * Proposals from draft to decision, venue requests through the booking service, registration and the
 * waitlist, tickets, door scanning, merit points (Observer pattern), cancelling, and the attendee list.
 */

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Facility;
use App\Models\MeritRecord;
use App\Models\Registration;
use App\Services\EventService;
use Tests\TestCase;

class EventsTest extends TestCase
{
    private function proposal(array $over = []): array
    {
        $slot = $this->freeSlot(Facility::find(12), 5, 2);

        return $over + ['title' => 'Coding Night', 'description' => 'Learn and build.', 'category' => 'academic', 'date' => $slot->toDateString(),
            'start_time' => $slot->format('H:i'), 'end_time' => $slot->copy()->addHours(2)->format('H:i'), 'quota' => 60, 'budget' => 150,
            'merit_points' => 3, 'facility_id' => 12, 'action' => 'submit'];
    }

    // ---------- Module 5: proposals ----------

    public function test_draft_then_submit_requests_the_venue_through_the_booking_service(): void
    {
        $this->as('tan.meiling')->post('/committee/proposals', $this->proposal(['action' => 'draft']))->assertRedirect();
        $event = Event::where('title', 'Coding Night')->firstOrFail();
        $this->assertSame('draft', $event->status);
        $this->assertNull($event->venue_booking_id);
        $this->as('tan.meiling')->get("/committee/proposals/{$event->id}/edit")->assertOk();

        $this->as('tan.meiling')->put("/committee/proposals/{$event->id}", $this->proposal(['title' => 'Coding Night 2']))->assertRedirect('/committee/proposals');
        $event->refresh();
        $this->assertSame('pending', $event->status);
        $this->assertSame('Coding Night 2', $event->title);
        $this->assertSame('pending', $event->venueBooking->status);
        $this->assertSame(12, $event->venueBooking->facility_id);
        $this->as('tan.meiling')->put("/committee/proposals/{$event->id}", $this->proposal())->assertStatus(403); // no edits after submitting
        $this->as('tan.meiling')->delete("/committee/proposals/{$event->id}")->assertStatus(409);
    }

    public function test_proposal_rules(): void
    {
        $this->as('tan.meiling')->post('/committee/proposals', $this->proposal(['quota' => 500]))->assertSessionHasErrors('quota'); // DK A holds 150
        $this->as('tan.meiling')->post('/committee/proposals', $this->proposal(['date' => today()->subDay()->toDateString()]))->assertSessionHasErrors('date');
        $this->as('tan.meiling')->post('/committee/proposals', $this->proposal(['end_time' => '07:00']))->assertSessionHasErrors('end_time');
        $this->as('tan.meiling')->post('/committee/proposals', $this->proposal(['merit_points' => 11]))->assertSessionHasErrors('merit_points');
        $this->as('tan.meiling')->post('/committee/proposals', $this->proposal(['category' => 'party']))->assertSessionHasErrors('category');
        $this->as('tan.meiling')->post('/committee/proposals', $this->proposal(['facility_id' => 999999]))->assertSessionHasErrors('facility_id');
        $this->assertSame(0, Event::where('title', 'Coding Night')->count());
    }

    public function test_a_start_time_that_has_passed_today_is_refused(): void
    {
        $this->travelTo(today()->setTime(15, 0));
        $this->as('tan.meiling')->post('/committee/proposals', $this->proposal(['date' => today()->toDateString(), 'start_time' => '10:00', 'end_time' => '12:00']))
            ->assertSessionHasErrors('start_time');
        $this->assertSame(0, Event::where('title', 'Coding Night')->count());
    }

    public function test_a_quota_too_big_for_the_venue_says_why_on_the_form(): void
    {
        $this->as('tan.meiling')->from('/committee/proposals/new')->followingRedirects()
            ->post('/committee/proposals', $this->proposal(['quota' => 500]))->assertOk()->assertSee('holds 150 people');
    }

    public function test_only_the_president_or_secretary_proposes(): void
    {
        $this->as('chong.kaixuan')->post('/committee/proposals', $this->proposal())->assertStatus(403); // treasurer
        $this->as('arjun.nair')->post('/committee/proposals', $this->proposal())->assertRedirect(); // secretary
    }

    public function test_a_venue_another_club_asked_for_keeps_the_proposal_a_draft(): void
    {
        $data = $this->proposal();
        $this->as('tan.meiling')->post('/committee/proposals', $data)->assertRedirect('/committee/proposals');
        $this->as('ong.zixuan')->post('/committee/proposals', ['title' => 'Hack Day'] + $data)->assertSessionHasErrors('facility_id');
        $this->assertSame('draft', Event::where('title', 'Hack Day')->value('status'));
    }

    public function test_a_draft_can_be_deleted_by_its_own_club_only(): void
    {
        $this->as('tan.meiling')->post('/committee/proposals', $this->proposal(['action' => 'draft']));
        $event = Event::where('title', 'Coding Night')->firstOrFail();
        $this->as('ong.zixuan')->delete("/committee/proposals/{$event->id}")->assertNotFound();
        $this->as('tan.meiling')->delete("/committee/proposals/{$event->id}")->assertRedirect('/committee/proposals');
        $this->assertNull(Event::find($event->id));
    }

    public function test_the_advisor_approves_or_rejects(): void
    {
        $this->as('tan.meiling')->post('/committee/proposals', $this->proposal());
        $event = Event::where('title', 'Coding Night')->firstOrFail();
        $this->as('lee.chonghao')->get("/proposals/{$event->id}/review")->assertOk()->assertSee('Coding Night');
        $this->as('lee.chonghao')->post("/proposals/{$event->id}/decide", ['decision' => 'reject'])->assertSessionHasErrors('comment');
        $this->as('lee.chonghao')->post("/proposals/{$event->id}/decide", ['decision' => 'approve'])->assertRedirect('/advisor/proposals');
        $this->assertSame('approved', $event->fresh()->status);
        $this->assertSame($this->user('lee.chonghao')->id, $event->fresh()->approved_by);
        $this->assertTrue($this->notices($this->user('tan.meiling'))->contains('title', 'Proposal approved'));
        $this->as('lee.chonghao')->post("/proposals/{$event->id}/decide", ['decision' => 'approve'])->assertStatus(409);
    }

    public function test_a_rejected_proposal_frees_its_venue(): void
    {
        $this->as('tan.meiling')->post('/committee/proposals', $this->proposal());
        $event = Event::where('title', 'Coding Night')->firstOrFail();
        $this->as('rachel.ooi')->post("/proposals/{$event->id}/decide", ['decision' => 'reject', 'comment' => 'Budget too high'])->assertRedirect('/admin/events');
        $this->assertSame('rejected', $event->fresh()->status);
        $this->assertSame('Budget too high', $event->fresh()->rejection_reason);
        $this->assertSame('cancelled', $event->venueBooking->fresh()->status);
        $this->assertStringContainsString('Budget too high', $this->notices($this->user('arjun.nair'))->last()['body']);
    }

    public function test_an_event_without_a_venue_cannot_be_approved(): void
    {
        $this->as('tan.meiling')->post('/committee/proposals', $this->proposal());
        $event = Event::where('title', 'Coding Night')->firstOrFail();
        $event->venueBooking->update(['status' => 'rejected']);
        $this->as('lee.chonghao')->post("/proposals/{$event->id}/decide", ['decision' => 'approve'])->assertSessionHasErrors('decision');
        $this->assertSame('pending', $event->fresh()->status);
    }

    // ---------- Module 6: registration and the waitlist ----------

    public function test_register_get_a_ticket_and_cannot_register_twice(): void
    {
        $event = $this->event();
        $s = $this->freeStudents()->first();
        $this->as($s)->get('/events')->assertOk()->assertSee($event->title);
        $this->as($s)->get("/events/{$event->id}")->assertOk();
        $this->as($s)->post("/events/{$event->id}/register")->assertRedirect();
        $reg = Registration::where('event_id', $event->id)->where('student_id', $s->id)->firstOrFail();
        $this->assertSame('registered', $reg->status);
        $this->as($s)->get("/tickets/{$reg->id}")->assertOk()->assertSee('<svg', false);
        $this->as($s)->post("/events/{$event->id}/register")->assertSessionHasErrors('event');
        $this->assertSame(1, Registration::where('event_id', $event->id)->where('student_id', $s->id)->count());
    }

    public function test_a_student_cannot_hold_places_at_two_events_at_the_same_time(): void
    {
        $day = now()->addDays(4);
        $first = $this->event(1, $day->copy()->setTime(10, 0));            // 10:00 to 12:00
        $overlap = $this->event(2, $day->copy()->setTime(11, 0));          // 11:00 to 13:00
        $after = $this->event(2, $day->copy()->setTime(12, 0));            // starts when the first ends
        $s = $this->freeStudents()->first();
        Registration::where('student_id', $s->id)->whereIn('status', ['registered', 'waitlisted'])->update(['status' => 'cancelled']);

        $this->as($s)->post("/events/{$first->id}/register")->assertSessionHasNoErrors();
        $this->as($s)->post("/events/{$overlap->id}/register")->assertSessionHasErrors('event');
        $this->assertStringContainsString($first->title, session('errors')->first('event'));
        $this->as($s)->post("/events/{$after->id}/register")->assertSessionHasNoErrors();

        $reg = Registration::where('event_id', $first->id)->where('student_id', $s->id)->firstOrFail();
        $this->as($s)->post("/tickets/{$reg->id}/cancel")->assertRedirect();
        $this->as($s)->post("/events/{$overlap->id}/register")->assertSessionHasErrors('event'); // still clashes with the 12:00 event
        Registration::where('event_id', $after->id)->where('student_id', $s->id)->update(['status' => 'cancelled']);
        $this->as($s)->post("/events/{$overlap->id}/register")->assertSessionHasNoErrors();
    }

    public function test_a_full_event_waitlists_and_a_cancellation_promotes_the_next_student(): void
    {
        $event = $this->event(1, null, ['quota' => 2]);
        [$a, $b, $c] = $this->freeStudents(3)->all();
        foreach ([$a, $b, $c] as $s) {
            $this->as($s)->post("/events/{$event->id}/register");
        }
        $regC = Registration::where('event_id', $event->id)->where('student_id', $c->id)->firstOrFail();
        $this->assertSame('waitlisted', $regC->status);
        $regA = Registration::where('event_id', $event->id)->where('student_id', $a->id)->firstOrFail();
        $this->as($a)->post("/tickets/{$regA->id}/cancel")->assertRedirect('/events');
        $this->assertSame('cancelled', $regA->fresh()->status);
        $this->assertSame('registered', $regC->fresh()->status);
        $this->assertSame('You have a place', $this->notices($c)->last()['title']);
        $this->assertSame(2, Registration::where('event_id', $event->id)->where('status', 'registered')->count());

        // Registering again after cancelling gives a place at the back of the queue
        $this->as($a)->post("/events/{$event->id}/register");
        $this->assertSame('waitlisted', $regA->fresh()->status);
    }

    public function test_cancelling_a_waitlist_place_promotes_nobody(): void
    {
        $event = $this->event(1, null, ['quota' => 1]);
        [$a, $b, $c] = $this->freeStudents(3)->all();
        $this->register($event, $a);
        $rb = $this->register($event, $b, 'waitlisted');
        $rc = $this->register($event, $c, 'waitlisted');
        $this->as($b)->post("/tickets/{$rb->id}/cancel");
        $this->assertSame('waitlisted', $rc->fresh()->status);
    }

    public function test_registration_is_closed_when_it_should_be(): void
    {
        $s = $this->freeStudents()->first();
        $pending = $this->event(1, null, ['status' => 'pending']);
        $this->as($s)->post("/events/{$pending->id}/register")->assertSessionHasErrors('event');
        $venueNotReady = $this->event();
        $venueNotReady->venueBooking->update(['status' => 'pending']);
        $this->as($s)->post("/events/{$venueNotReady->id}/register")->assertSessionHasErrors('event');
        $this->assertStringContainsString('not confirmed', session('errors')->first('event'));
        $this->travelTo(today()->setTime(9, 0));
        $started = $this->event(1, today()->setTime(8, 30));
        $this->as($s)->post("/events/{$started->id}/register")->assertSessionHasErrors('event');
        $this->assertSame(0, Registration::where('student_id', $s->id)->whereIn('event_id', [$pending->id, $venueNotReady->id, $started->id])->count());
    }

    public function test_a_ticket_belongs_to_its_student(): void
    {
        $event = $this->event();
        [$a, $b] = $this->freeStudents(2)->all();
        $reg = $this->register($event, $a);
        $this->as($b)->get("/tickets/{$reg->id}")->assertNotFound();
        $this->as($b)->post("/tickets/{$reg->id}/cancel")->assertNotFound();
        $this->assertSame('registered', $reg->fresh()->status);
    }

    public function test_event_search_and_category_filter(): void
    {
        $event = $this->event(1, null, ['title' => 'Zumba Marathon', 'category' => 'sports']);
        $s = $this->freeStudents()->first();
        $this->as($s)->get('/events?q=zumba')->assertOk()->assertSee('Zumba Marathon');
        $this->as($s)->get('/events?q=nothing-like-this')->assertOk()->assertDontSee('Zumba Marathon');
        $this->as($s)->get('/events?category=academic')->assertOk()->assertDontSee('Zumba Marathon');
        $this->as($s)->get('/events?category=sports')->assertOk()->assertSee('Zumba Marathon');
        $this->as($s)->get('/events?category=<script>')->assertOk();
    }

    // ---------- Module 6: attendance and merit ----------

    public function test_door_scan_records_attendance_and_awards_merit(): void
    {
        $this->travelTo(today()->setTime(9, 0));
        $event = $this->event(1, today()->setTime(10, 0), ['merit_points' => 4]);
        $s = $this->freeStudents()->first();
        $reg = $this->register($event, $s);
        $this->as('arjun.nair')->post("/committee/scanner/{$reg->id}")->assertSessionHasErrors('code'); // 09:00, doors open at 09:30
        $this->travelTo(today()->setTime(9, 45));
        $this->as('arjun.nair')->get("/committee/scanner?event={$event->id}&code={$reg->qr_token}")->assertOk()->assertSee($s->name);
        $this->as('arjun.nair')->post("/committee/scanner/{$reg->id}")->assertRedirect();
        $this->assertNotNull($reg->attendance()->first());
        $this->assertSame(4, (int) MeritRecord::where('student_id', $s->id)->where('attendance_id', $reg->attendance()->value('id'))->value('points'));
        $this->assertSame('Attendance recorded', $this->notices($s)->last()['title']);
        $this->as('arjun.nair')->post("/committee/scanner/{$reg->id}")->assertSessionHasErrors('code'); // twice
        $this->assertSame(1, Attendance::where('registration_id', $reg->id)->count());
        $this->as($s)->post("/tickets/{$reg->id}/cancel")->assertSessionHasErrors('event'); // attended already
        $this->as($s)->get('/merit')->assertOk()->assertSee($event->title);
    }

    public function test_committee_members_get_the_bonus(): void
    {
        $this->travelTo(today()->setTime(9, 45));
        $event = $this->event(1, today()->setTime(10, 0), ['merit_points' => 3]);
        $reg = $this->register($event, $this->user('chong.kaixuan'));
        $this->as('arjun.nair')->post("/committee/scanner/{$reg->id}")->assertRedirect();
        $this->assertSame(5, (int) MeritRecord::where('attendance_id', $reg->attendance()->value('id'))->value('points'));
    }

    public function test_waitlisted_or_foreign_tickets_cannot_be_scanned(): void
    {
        $this->travelTo(today()->setTime(9, 45));
        $event = $this->event(1, today()->setTime(10, 0));
        [$a, $b] = $this->freeStudents(2)->all();
        $wait = $this->register($event, $a, 'waitlisted');
        $this->as('arjun.nair')->post("/committee/scanner/{$wait->id}")->assertSessionHasErrors('code');
        $foreign = $this->register($this->event(2, today()->setTime(10, 0)), $b);
        $this->as('arjun.nair')->post("/committee/scanner/{$foreign->id}")->assertNotFound();
        $this->assertSame(0, Attendance::whereIn('registration_id', [$wait->id, $foreign->id])->count());
    }

    public function test_scanning_closes_when_the_event_ends(): void
    {
        $this->travelTo(today()->setTime(13, 0));
        $event = $this->event(1, today()->setTime(10, 0)); // 10:00 to 12:00
        $reg = $this->register($event, $this->freeStudents()->first());
        $this->as('arjun.nair')->post("/committee/scanner/{$reg->id}")->assertSessionHasErrors('code');
    }

    // ---------- Committee tools: cancel an event, attendee list ----------

    public function test_the_committee_cancels_an_event_with_a_reason(): void
    {
        $event = $this->event();
        [$a, $b] = $this->freeStudents(2)->all();
        $ra = $this->register($event, $a);
        $rb = $this->register($event, $b, 'waitlisted');
        $this->as('chong.kaixuan')->post("/committee/proposals/{$event->id}/cancel", ['reason' => 'x'])->assertStatus(403);
        $this->as('tan.meiling')->post("/committee/proposals/{$event->id}/cancel", [])->assertSessionHasErrors('reason');
        $this->as('tan.meiling')->post("/committee/proposals/{$event->id}/cancel", ['reason' => 'Speaker is sick'])->assertSessionHas('status');
        $this->assertSame('cancelled', $event->fresh()->status);
        $this->assertSame('cancelled', $event->venueBooking->fresh()->status);
        $this->assertSame('cancelled', $ra->fresh()->status);
        $this->assertSame('cancelled', $rb->fresh()->status);
        $this->assertStringContainsString('Speaker is sick', $this->notices($a)->last()['body']);
        $this->assertStringContainsString('Speaker is sick', $this->notices($b)->last()['body']);
        // The student can still open the cancelled event
        $this->as($a)->get("/events/{$event->id}")->assertOk()->assertSee('cancelled');
        $this->as('tan.meiling')->post("/committee/proposals/{$event->id}/cancel", ['reason' => 'again'])->assertSessionHasErrors('event');
    }

    public function test_attendee_list_and_csv(): void
    {
        $event = $this->event();
        $s = $this->freeStudents()->first();
        $this->register($event, $s);
        $this->as('tan.meiling')->get("/committee/proposals/{$event->id}/attendees")->assertOk()->assertSee($s->name);
        $csv = $this->as('tan.meiling')->get("/committee/proposals/{$event->id}/attendees?format=csv");
        $csv->assertOk();
        $this->assertStringContainsString($s->student->student_no, $csv->streamedContent());
        $this->as('ong.zixuan')->get("/committee/proposals/{$event->id}/attendees")->assertNotFound();
    }

    // ---------- Housekeeping ----------

    public function test_finished_and_undecided_events_are_closed_off(): void
    {
        $done = $this->event(1, now()->subDays(2)->setTime(10, 0));
        $undecided = $this->event(1, now()->subDays(1)->setTime(10, 0), ['status' => 'pending']);
        $noVenue = $this->event(1, now()->subHours(1));
        $noVenue->venueBooking->update(['status' => 'pending']);
        app(EventService::class)->completeFinished();
        $this->assertSame('completed', $done->fresh()->status);
        $this->assertSame('rejected', $undecided->fresh()->status);
        $this->assertSame('cancelled', $noVenue->fresh()->status);
    }

    public function test_the_event_details_service_matches_the_page(): void
    {
        $event = $this->event();
        $this->register($event, $this->freeStudents()->first());
        $this->api('GET', "events/{$event->id}")->assertJson(['registered' => 1, 'quota' => $event->quota]);
    }
}
