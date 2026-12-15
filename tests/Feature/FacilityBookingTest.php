<?php

/*
 * Automated tests: Module 3, Facility Management, and Module 4, Facility Booking.
 * Author: Tan Jin Zhen (Member B)
 * Facility records, halls and courts, fault reports, club venue requests, personal bookings and
 * every booking rule, the booking states (State pattern), check-in and the no-show sweep.
 */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Facility;
use App\Models\FaultReport;
use App\Models\Restriction;
use App\Models\User;
use App\Patterns\State\InvalidBookingTransition;
use Illuminate\Support\Str;
use Tests\TestCase;

class FacilityBookingTest extends TestCase
{
    private function book(User $u, Facility $f, $start, int $hours = 1)
    {
        return $this->as($u)->post("/facilities/{$f->id}/book", ['date' => $start->toDateString(), 'start' => $start->format('H:i'), 'hours' => $hours]);
    }

    private function bookingError(): string
    {
        return (string) session('errors')?->first('booking');
    }

    private function facilityForm(array $over = []): array
    {
        return $over + ['name' => 'Squash Court', 'type' => 'badminton_court', 'location' => '6', 'parent_id' => null, 'capacity' => 4, 'bookable_by' => 'student',
            'open_time' => '08:00', 'close_time' => '22:00', 'max_hours_per_booking' => 2, 'advance_days' => 7, 'status' => 'available'];
    }

    // ---------- Module 4: personal bookings ----------

    public function test_a_student_books_a_free_slot_and_gets_a_pass(): void
    {
        $u = $this->freeStudents()->first();
        $court = $this->facility();
        $slot = $this->freeSlot($court, 2, 2, $u);
        $res = $this->book($u, $court, $slot, 2);
        $b = Booking::where('student_id', $u->id)->where('start_datetime', $slot)->firstOrFail();
        $res->assertRedirect("/bookings/{$b->id}");
        $this->assertSame('confirmed', $b->status);
        $this->assertSame(2, (int) $b->start_datetime->diffInHours($b->end_datetime));
        $this->assertSame(40, strlen($b->qr_token));
        $this->as($u)->get("/bookings/{$b->id}")->assertOk()->assertSee($b->reference())->assertSee('<svg', false);
        $this->as($u)->get('/bookings')->assertOk()->assertSee($court->name);
    }

    public function test_every_booking_rule_is_enforced(): void
    {
        $u = $this->freeStudents()->first();
        $court = $this->facility();
        $slot = $this->freeSlot($court, 2, 1, $u);

        $this->book($u, $court, $slot, 3)->assertSessionHasErrors('hours');
        $this->book($u, $court, now()->subDay()->setTime(10, 0))->assertSessionHasErrors('booking');
        $this->assertStringContainsString('Starts in the future', $this->bookingError());
        $this->book($u, $court, now()->addDays(10)->setTime(10, 0))->assertSessionHasErrors('booking');
        $this->assertStringContainsString('days ahead', $this->bookingError());
        $this->book($u, $court, $slot->copy()->setTime(6, 0))->assertSessionHasErrors('booking');
        $this->assertStringContainsString('Within opening hours', $this->bookingError());
        $this->book($u, $court, $slot->copy()->setTime(22, 0), 2)->assertSessionHasErrors('booking'); // runs past closing

        $hall = Facility::find(1); // clubs only
        $this->book($u, $hall, $this->freeSlot($hall, 2, 1, $u))->assertSessionHasErrors('booking');
        $this->assertStringContainsString('Students can book this facility', $this->bookingError());
        $shut = Facility::where('status', 'under_maintenance')->firstOrFail();
        $this->book($u, $shut, $slot)->assertSessionHasErrors('booking');
        $this->assertStringContainsString('open for bookings', $this->bookingError());
        $this->assertSame(0, Booking::where('student_id', $u->id)->where('start_datetime', '>=', today())->whereIn('facility_id', [$court->id, 1, $shut->id])->where('created_at', '>=', now()->subMinute())->count());
    }

    public function test_one_booking_of_a_type_a_day_and_no_double_booking(): void
    {
        [$u, $other] = $this->freeStudents(2)->all();
        $left = Facility::find(2);
        $right = Facility::find(4);
        $slot = $this->freeSlot($left, 2, 1, $u);
        $this->book($u, $left, $slot)->assertRedirect();

        // Same type, same day, other court: refused
        $this->book($u, $right, $slot->copy()->addHours(3))->assertSessionHasErrors('booking');
        $this->assertStringContainsString('badminton', strtolower($this->bookingError()));
        // Someone else, same court and time: taken
        $this->book($other, $left, $slot)->assertSessionHasErrors('booking');
        $this->assertStringContainsString('The time is free', $this->bookingError());
        // Same student, same time, a different kind of facility: cannot be in two places
        $room = Facility::find(8);
        $this->book($u, $room, $slot)->assertSessionHasErrors('booking');
        $this->assertStringContainsString('No other booking of yours', $this->bookingError());
    }

    public function test_a_court_cannot_be_booked_while_its_hall_is_booked(): void
    {
        $u = $this->freeStudents()->first();
        $slot = $this->freeSlot(Facility::find(2), 2, 1, $u);
        Booking::create(['facility_id' => 1, 'booking_type' => 'club', 'start_datetime' => $slot, 'end_datetime' => $slot->copy()->addHours(2), 'status' => 'confirmed']);
        $this->book($u, Facility::find(2), $slot)->assertSessionHasErrors('booking');
        $this->assertStringContainsString('The time is free', $this->bookingError());
    }

    public function test_a_court_inside_a_closed_hall_cannot_be_booked(): void
    {
        $u = $this->freeStudents()->first();
        $slot = $this->freeSlot(Facility::find(2), 2, 1, $u);
        Facility::find(1)->update(['status' => 'under_maintenance']);
        $this->book($u, Facility::find(2), $slot)->assertSessionHasErrors('booking');
    }

    public function test_cancel_up_to_the_limit_before_the_start(): void
    {
        $u = $this->freeStudents()->first();
        $court = $this->facility();
        $b = $this->booking($u, $court, $this->freeSlot($court, 2, 1, $u));
        $this->as($u)->post("/bookings/{$b->id}/cancel")->assertRedirect('/bookings');
        $this->assertSame('cancelled', $b->fresh()->status);
        $this->as($u)->post("/bookings/{$b->id}/cancel")->assertSessionHasErrors('booking'); // already cancelled

        $this->travelTo(today()->setTime(9, 0));
        $soon = $this->booking($u, $court, today()->setTime(9, 30));
        $this->as($u)->post("/bookings/{$soon->id}/cancel")->assertSessionHasErrors('booking');
        $this->assertSame('confirmed', $soon->fresh()->status);
    }

    public function test_a_cancelled_slot_is_free_again(): void
    {
        [$u, $other] = $this->freeStudents(2)->all();
        $court = $this->facility();
        $slot = $this->freeSlot($court, 2, 1, $u);
        $b = $this->booking($u, $court, $slot);
        $this->as($u)->post("/bookings/{$b->id}/cancel");
        $this->book($other, $court, $slot)->assertRedirect();
        $this->assertSame('confirmed', Booking::where('student_id', $other->id)->where('start_datetime', $slot)->value('status'));
    }

    public function test_slot_page_and_map(): void
    {
        $u = $this->freeStudents()->first();
        $court = $this->facility();
        $slot = $this->freeSlot($court, 1, 1, $u);
        $this->as($u)->get("/facilities/{$court->id}/book?date={$slot->toDateString()}&start={$slot->format('H:i')}&hours=1")->assertOk()->assertSee('The time is free');
        $this->as($u)->get("/facilities/{$court->id}/book?date=2020-99-99")->assertOk();
        $this->as($u)->get('/facilities/'.Facility::where('status', 'inactive')->value('id').'/book')->assertStatus(Facility::where('status', 'inactive')->exists() ? 404 : 404);
        $this->as($u)->get('/map')->assertOk()->assertSee($court->name);
    }

    // ---------- State pattern: check-in and no-shows ----------

    public function test_check_in_only_inside_the_window(): void
    {
        $u = $this->freeStudents()->first();
        $court = $this->facility();
        $this->travelTo(today()->setTime(9, 0));
        $b = $this->booking($u, $court, today()->setTime(10, 0));
        $this->as('siti.nurhaliza')->post("/scanner/{$b->id}")->assertSessionHasErrors('booking'); // 09:00 is too early
        $this->travelTo(today()->setTime(9, 50));
        $this->as('siti.nurhaliza')->get('/scanner?code='.$b->qr_token)->assertOk()->assertSee($u->name);
        $this->as('siti.nurhaliza')->get('/scanner?code='.$b->reference())->assertOk()->assertSee($u->name);
        $this->as('siti.nurhaliza')->post("/scanner/{$b->id}")->assertRedirect('/scanner');
        $this->assertSame('checked_in', $b->fresh()->status);
        $this->assertNotNull($b->fresh()->checked_in_at);
        $this->as('siti.nurhaliza')->post("/scanner/{$b->id}")->assertSessionHasErrors('booking'); // twice
    }

    public function test_a_late_booking_becomes_a_no_show_and_three_bring_a_ban(): void
    {
        $u = $this->freeStudents()->first();
        $court = $this->facility();
        $this->travelTo(today()->setTime(9, 0));
        Booking::where('student_id', $u->id)->where('status', 'no_show')->delete();
        $bookings = collect([3, 2, 1])->map(fn ($d) => $this->booking($u, $court, today()->subDays($d)->setTime(8, 0)));
        $this->as($u)->get('/bookings')->assertOk(); // the page runs the sweep
        $bookings->each(fn ($b) => $this->assertSame('no_show', $b->fresh()->status));
        $this->assertTrue($this->notices($u)->contains('title', 'Marked as no-show'));
        $ban = Restriction::where('user_id', $u->id)->where('type', 'booking_ban')->latest('id')->firstOrFail();
        $this->assertStringContainsString('Automatic: 3 no-shows', $ban->reason);
        $this->assertTrue($u->hasActiveBan('booking_ban'));
        $this->assertTrue($this->notices($u)->contains('title', 'Booking is stopped'));
    }

    public function test_the_state_pattern_refuses_moves_that_make_no_sense(): void
    {
        $u = $this->freeStudents()->first();
        $b = $this->booking($u, $this->facility(), now()->addDays(2)->setTime(10, 0), 1, 'cancelled');
        foreach (['checkIn', 'cancel', 'cancelByStaff', 'markNoShow'] as $move) {
            try {
                $b->{$move}();
                $this->fail("{$move} worked on a cancelled booking");
            } catch (InvalidBookingTransition) {
                $this->assertSame('cancelled', $b->fresh()->status);
            }
        }
        $this->expectException(InvalidBookingTransition::class);
        $b->approve($this->user('siti.nurhaliza')->id);
    }

    // ---------- Module 3: facilities ----------

    public function test_facilities_staff_add_and_edit_facilities(): void
    {
        $this->as('siti.nurhaliza')->post('/facilities', $this->facilityForm())->assertRedirect('/facilities');
        $f = Facility::where('name', 'Squash Court')->firstOrFail();
        $this->as('siti.nurhaliza')->post('/facilities', $this->facilityForm())->assertSessionHasErrors('name'); // same name, same venue
        $this->as('siti.nurhaliza')->post('/facilities', $this->facilityForm(['close_time' => '07:00']))->assertSessionHasErrors('close_time');
        $this->as('siti.nurhaliza')->post('/facilities', $this->facilityForm(['name' => 'X', 'type' => 'spaceship']))->assertSessionHasErrors('type');
        $this->as('siti.nurhaliza')->post('/facilities', $this->facilityForm(['name' => 'X', 'location' => '99']))->assertSessionHasErrors('location');
        $this->as('siti.nurhaliza')->put("/facilities/{$f->id}", $this->facilityForm(['capacity' => 6]))->assertSessionHas('status');
        $this->assertSame(6, $f->fresh()->capacity);
    }

    public function test_hall_and_court_rules(): void
    {
        $this->as('siti.nurhaliza')->post('/facilities', $this->facilityForm(['parent_id' => 1, 'location' => '12']))->assertSessionHasErrors('parent_id'); // other venue
        $this->as('siti.nurhaliza')->post('/facilities', $this->facilityForm(['parent_id' => 2]))->assertSessionHasErrors('parent_id'); // a court inside a court
        $this->as('siti.nurhaliza')->put('/facilities/1', $this->facilityForm(['name' => 'Whole hall', 'type' => 'hall', 'parent_id' => 5, 'location' => '6']))->assertSessionHasErrors('parent_id');
        $this->as('siti.nurhaliza')->put('/facilities/2', $this->facilityForm(['name' => 'Badminton Court Left', 'parent_id' => 2]))->assertSessionHasErrors('parent_id'); // itself
        $this->as('siti.nurhaliza')->post('/facilities', $this->facilityForm(['parent_id' => 1]))->assertRedirect('/facilities');
        $this->assertSame(1, Facility::where('name', 'Squash Court')->value('parent_id'));
    }

    public function test_closing_a_facility_cancels_its_future_bookings_without_no_shows(): void
    {
        $u = $this->freeStudents()->first();
        $court = $this->facility();
        $b = $this->booking($u, $court, $this->freeSlot($court, 2, 1, $u));
        $data = $court->only(['name', 'type', 'location', 'parent_id', 'capacity', 'bookable_by', 'max_hours_per_booking', 'advance_days']);
        $data += ['open_time' => substr($court->open_time, 0, 5), 'close_time' => substr($court->close_time, 0, 5), 'status' => 'under_maintenance'];
        $this->as('siti.nurhaliza')->put("/facilities/{$court->id}", $data)->assertSessionHas('status');
        $this->assertSame('cancelled', $b->fresh()->status);
        $this->assertSame('Booking cancelled', $this->notices($u)->last()['title']);
        $this->assertStringContainsString('does not count as a no-show', $this->notices($u)->last()['body']);
    }

    public function test_closing_a_facility_during_the_check_in_window_does_not_make_a_no_show(): void
    {
        $u = $this->freeStudents()->first();
        $court = $this->facility();
        $this->travelTo(today()->setTime(10, 5));
        $b = $this->booking($u, $court, today()->setTime(10, 0)); // started 5 minutes ago, not checked in yet
        app(\App\Services\BookingService::class)->closeFacility($court, $court->name.' is under maintenance.');
        $this->travelTo(today()->setTime(10, 30));
        app(\App\Services\BookingService::class)->sweepNoShows();
        $this->assertNotSame('no_show', $b->fresh()->status);
        $this->assertSame('cancelled', $b->fresh()->status);
    }

    public function test_closing_a_hall_calls_off_the_event_booked_in_it(): void
    {
        $start = $this->freeSlot(Facility::find(1), 3, 2);
        $event = $this->event(1, $start);
        $event->venueBooking->update(['facility_id' => 1]);
        $s = $this->freeStudents()->first();
        $reg = $this->register($event, $s);
        app(\App\Services\BookingService::class)->closeFacility(Facility::find(1), 'Whole hall is under maintenance.');
        $this->assertSame('cancelled', $event->fresh()->status);
        $this->assertSame('cancelled', $reg->fresh()->status);
        $this->assertStringContainsString('Whole hall is under maintenance', $event->fresh()->rejection_reason);
        $this->assertTrue($this->notices($s)->contains(fn ($n) => str_contains($n['title'], 'is cancelled')));
    }

    // ---------- Module 3: faults ----------

    public function test_anyone_reports_a_fault_and_staff_fix_it(): void
    {
        $u = $this->freeStudents()->first();
        $room = Facility::find(10);
        $this->as($u)->post('/faults', ['facility_id' => $room->id, 'description' => 'short', 'priority' => 'low'])->assertSessionHasErrors('description');
        $this->as($u)->post('/faults', ['facility_id' => $room->id, 'description' => 'The aircon is leaking water.', 'priority' => 'urgent'])->assertSessionHasErrors('priority');
        $this->as($u)->post('/faults', ['facility_id' => $room->id, 'description' => 'The aircon is leaking water.', 'priority' => 'high'])->assertSessionHas('status');
        $fault = FaultReport::latest('id')->firstOrFail();
        $this->assertSame('open', $fault->status);

        $this->as('siti.nurhaliza')->post("/faults/{$fault->id}/start")->assertSessionHas('status');
        $this->assertSame('in_progress', $fault->fresh()->status);
        $this->assertSame($this->user('siti.nurhaliza')->id, $fault->fresh()->assigned_to);
        $this->as('siti.nurhaliza')->post("/faults/{$fault->id}/start")->assertStatus(409);

        $this->as('siti.nurhaliza')->post("/faults/{$fault->id}/close")->assertSessionHas('status');
        $this->assertSame('under_maintenance', $room->fresh()->status);
        $this->as('siti.nurhaliza')->post("/faults/{$fault->id}/resolve")->assertSessionHas('status');
        $this->assertSame('resolved', $fault->fresh()->status);
        $this->assertSame('available', $room->fresh()->status);
        $this->assertSame('Fault fixed', $this->notices($u)->last()['title']);
        $this->as('siti.nurhaliza')->post("/faults/{$fault->id}/resolve")->assertStatus(409);
        $this->as('siti.nurhaliza')->post("/faults/{$fault->id}/close")->assertStatus(409);
    }

    public function test_a_facility_stays_closed_until_the_fault_that_closed_it_is_fixed(): void
    {
        $room = Facility::find(10);
        $u = $this->freeStudents()->first();
        $big = FaultReport::create(['facility_id' => $room->id, 'reported_by' => $u->id, 'description' => 'Ceiling is falling down.', 'priority' => 'high', 'status' => 'open']);
        $small = FaultReport::create(['facility_id' => $room->id, 'reported_by' => $u->id, 'description' => 'One light is flickering.', 'priority' => 'low', 'status' => 'open']);
        $this->as('siti.nurhaliza')->post("/faults/{$big->id}/close")->assertSessionHas('status');
        $this->as('siti.nurhaliza')->post("/faults/{$small->id}/resolve")->assertSessionHas('status');
        $this->assertSame('under_maintenance', $room->fresh()->status, 'Fixing the small fault reopened a room whose ceiling is still broken.');
        $this->as('siti.nurhaliza')->post("/faults/{$big->id}/resolve")->assertSessionHas('status');
        $this->assertSame('available', $room->fresh()->status);
    }

    // ---------- Module 3: club venue requests ----------

    public function test_approving_a_venue_bumps_student_bookings_and_tells_everyone(): void
    {
        $u = $this->freeStudents()->first();
        $court = Facility::find(2);
        $slot = $this->freeSlot(Facility::find(1), 3, 2, $u);
        $mine = $this->booking($u, $court, $slot);
        $event = Event::create(['club_id' => 1, 'title' => 'Hall night', 'description' => 'x', 'category' => 'sports', 'start_datetime' => $slot, 'end_datetime' => $slot->copy()->addHours(2),
            'quota' => 50, 'budget' => 0, 'merit_points' => 2, 'status' => 'pending']);
        $req = Booking::create(['facility_id' => 1, 'booking_type' => 'club', 'event_id' => $event->id, 'start_datetime' => $slot, 'end_datetime' => $slot->copy()->addHours(2), 'status' => 'pending']);
        $event->update(['venue_booking_id' => $req->id]);

        $this->as('siti.nurhaliza')->get('/venue-requests')->assertOk()->assertSee('Hall night');
        $this->as('siti.nurhaliza')->post("/venue-requests/{$req->id}", ['decision' => 'approve'])->assertSessionHas('status');
        $this->assertSame('confirmed', $req->fresh()->status);
        $this->assertSame('cancelled', $mine->fresh()->status);
        $this->assertStringContainsString('Hall night', $this->notices($u)->last()['body']);
        $this->assertTrue($this->notices($this->user('tan.meiling'))->contains('title', 'Venue confirmed'));
        $this->as('siti.nurhaliza')->post("/venue-requests/{$req->id}", ['decision' => 'approve'])->assertSessionHasErrors('booking'); // twice
    }

    public function test_rejecting_a_venue_turns_the_proposal_down(): void
    {
        $slot = $this->freeSlot(Facility::find(12), 4, 2);
        $event = Event::create(['club_id' => 1, 'title' => 'Talk', 'description' => 'x', 'category' => 'academic', 'start_datetime' => $slot, 'end_datetime' => $slot->copy()->addHours(2),
            'quota' => 50, 'budget' => 0, 'merit_points' => 2, 'status' => 'pending']);
        $req = Booking::create(['facility_id' => 12, 'booking_type' => 'club', 'event_id' => $event->id, 'start_datetime' => $slot, 'end_datetime' => $slot->copy()->addHours(2), 'status' => 'pending']);
        $event->update(['venue_booking_id' => $req->id]);
        $this->as('siti.nurhaliza')->post("/venue-requests/{$req->id}", ['decision' => 'reject'])->assertSessionHas('status');
        $this->assertSame('rejected', $req->fresh()->status);
        $this->assertSame('rejected', $event->fresh()->status);
        $this->assertTrue($this->notices($this->user('tan.meiling'))->contains('title', 'Talk was not approved'));
    }

    public function test_a_venue_already_held_by_another_club_cannot_be_approved(): void
    {
        $slot = $this->freeSlot(Facility::find(12), 4, 2);
        Booking::create(['facility_id' => 12, 'booking_type' => 'club', 'start_datetime' => $slot, 'end_datetime' => $slot->copy()->addHours(2), 'status' => 'confirmed']);
        $req = Booking::create(['facility_id' => 12, 'booking_type' => 'club', 'start_datetime' => $slot, 'end_datetime' => $slot->copy()->addHours(2), 'status' => 'pending']);
        $this->as('siti.nurhaliza')->post("/venue-requests/{$req->id}", ['decision' => 'approve'])->assertSessionHasErrors('booking');
        $this->assertSame('pending', $req->fresh()->status);
        $personal = $this->booking($this->freeStudents()->first(), $this->facility(), now()->addDays(2)->setTime(10, 0));
        $this->as('siti.nurhaliza')->post("/venue-requests/{$personal->id}", ['decision' => 'approve'])->assertNotFound();
    }

    public function test_a_venue_for_a_cancelled_event_cannot_be_approved(): void
    {
        $event = $this->event(1, $this->freeSlot(Facility::find(12), 5, 2));
        $event->venueBooking->update(['status' => 'pending']);
        $event->update(['status' => 'cancelled']);
        $this->as('siti.nurhaliza')->post("/venue-requests/{$event->venue_booking_id}", ['decision' => 'approve'])->assertSessionHasErrors('booking');
    }
}
