<?php

/*
 * Automated tests: the 11 web services (shared by all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 * Every service answers in the IFA envelope, checks the key and the IFA fields, and gives S, F or E.
 */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Club;
use App\Models\Equipment;
use App\Models\Event;
use App\Models\Facility;
use App\Models\Restriction;
use App\Models\User;
use Tests\TestCase;

class WebServicesTest extends TestCase
{
    private function student(): User
    {
        return $this->user('aiman.rahman');
    }

    public function test_every_reply_has_the_ifa_envelope_and_echoes_the_request_id(): void
    {
        $res = $this->api('GET', 'ping', ['requestID' => 'abc-123']);
        $res->assertOk()->assertJson(['status' => 'S', 'requestID' => 'abc-123'])->assertJsonStructure(['status', 'timeStamp', 'requestID']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $res->json('timeStamp'));
    }

    public function test_a_wrong_or_missing_key_is_refused_with_401(): void
    {
        $this->api('GET', 'users/1', [], 'wrong-key')->assertStatus(401)->assertJson(['status' => 'E']);
        $this->getJson('/api/v1/users/1?requestID=x&timeStamp=2026-01-01%2010:00:00')->assertStatus(401)->assertJson(['status' => 'E']);
    }

    public function test_missing_request_id_or_time_stamp_is_refused_with_422(): void
    {
        $key = ['X-API-KEY' => (string) \App\Support\CampusSettings::get('api_key')];
        $this->withHeaders($key)->getJson('/api/v1/users/1?timeStamp=2026-01-01%2010:00:00')->assertStatus(422)->assertJson(['status' => 'E']);
        $this->withHeaders($key)->getJson('/api/v1/users/1?requestID=x')->assertStatus(422)->assertJson(['status' => 'E']);
        $this->withHeaders($key)->postJson('/api/v1/restrictions', ['userId' => 1])->assertStatus(422);
    }

    public function test_an_unknown_service_answers_e_404(): void
    {
        $this->api('GET', 'nothing-here')->assertStatus(404)->assertJson(['status' => 'E']);
        $this->api('GET', 'users/abc')->assertStatus(404)->assertJson(['status' => 'E']);
    }

    public function test_01_get_user_info(): void
    {
        $s = $this->student();
        $this->api('GET', "users/{$s->id}")->assertOk()->assertJson(['status' => 'S', 'user' => ['userId' => $s->id, 'role' => 'student', 'studentNo' => $s->student->student_no]])
            ->assertJsonMissingPath('user.password');
        $this->api('GET', 'users/999999')->assertJson(['status' => 'F', 'message' => 'User not found']);
    }

    public function test_02_check_user_restriction(): void
    {
        $s = $this->student();
        $this->api('GET', "users/{$s->id}/restrictions", ['type' => 'booking_ban'])->assertJson(['status' => 'S', 'restricted' => false]);
        Restriction::create(['user_id' => $s->id, 'type' => 'booking_ban', 'status' => 'active', 'reason' => 'Test', 'start_date' => today(), 'end_date' => today()->addDays(3)]);
        $this->api('GET', "users/{$s->id}/restrictions", ['type' => 'booking_ban'])
            ->assertJson(['status' => 'S', 'restricted' => true, 'reason' => 'Test', 'endDate' => today()->addDays(3)->toDateString()]);
        $this->api('GET', "users/{$s->id}/restrictions", ['type' => 'borrowing_ban'])->assertJson(['restricted' => false]);
        $this->api('GET', "users/{$s->id}/restrictions", ['type' => 'nonsense'])->assertStatus(422)->assertJson(['status' => 'E']);
        $this->api('GET', 'users/999999/restrictions', ['type' => 'booking_ban'])->assertJson(['status' => 'F']);
    }

    public function test_an_ended_or_lifted_ban_no_longer_restricts(): void
    {
        $s = $this->student();
        Restriction::create(['user_id' => $s->id, 'type' => 'booking_ban', 'status' => 'active', 'reason' => 'Old', 'start_date' => today()->subDays(10), 'end_date' => today()->subDay()]);
        Restriction::create(['user_id' => $s->id, 'type' => 'booking_ban', 'status' => 'lifted', 'reason' => 'Lifted', 'start_date' => today(), 'end_date' => today()->addDays(5)]);
        $this->api('GET', "users/{$s->id}/restrictions", ['type' => 'booking_ban'])->assertJson(['restricted' => false]);
    }

    public function test_03_create_restriction(): void
    {
        $s = $this->student();
        $res = $this->api('POST', 'restrictions', ['userId' => $s->id, 'type' => 'borrowing_ban', 'reason' => 'Automatic: test', 'days' => 4]);
        $res->assertOk()->assertJson(['status' => 'S', 'endDate' => today()->addDays(4)->toDateString()])->assertJsonStructure(['restrictionId']);
        $this->assertTrue($s->fresh()->hasActiveBan('borrowing_ban'));
        $this->assertSame('Borrowing is stopped', $this->notices($s)->last()['title']);
        // A second one of the same type while the first is in force: F
        $this->api('POST', 'restrictions', ['userId' => $s->id, 'type' => 'borrowing_ban', 'reason' => 'Again'])->assertJson(['status' => 'F']);
        // Bad input: E 422
        $this->api('POST', 'restrictions', ['userId' => $s->id, 'type' => 'other', 'reason' => 'x'])->assertStatus(422)->assertJson(['status' => 'E']);
        $this->api('POST', 'restrictions', ['userId' => $this->user('rachel.ooi')->id, 'type' => 'booking_ban', 'reason' => 'x'])->assertStatus(422);
        $this->api('POST', 'restrictions', ['userId' => $s->id, 'type' => 'booking_ban'])->assertStatus(422);
    }

    public function test_03_default_ban_length_comes_from_settings(): void
    {
        $s = $this->student();
        $this->api('POST', 'restrictions', ['userId' => $s->id, 'type' => 'booking_ban', 'reason' => 'x'])
            ->assertJson(['endDate' => today()->addDays(\App\Support\CampusSettings::rule('booking_ban_days'))->toDateString()]);
    }

    public function test_04_get_club_members(): void
    {
        $club = Club::find(1);
        $res = $this->api('GET', 'clubs/1/members')->assertJson(['status' => 'S', 'clubId' => 1, 'clubName' => $club->name, 'clubStatus' => 'approved']);
        $this->assertSame($club->members()->count(), count($res->json('members')));
        $this->assertContains('president', array_column($res->json('members'), 'position'));
        $this->api('GET', 'clubs/999999/members')->assertJson(['status' => 'F']);
    }

    public function test_05_check_availability(): void
    {
        $court = $this->facility();
        $start = $this->freeSlot($court);
        $q = ['startDateTime' => $start->format('Y-m-d H:i:s'), 'endDateTime' => $start->copy()->addHour()->format('Y-m-d H:i:s')];
        $this->api('GET', "facilities/{$court->id}/availability", $q)->assertJson(['status' => 'S', 'available' => true, 'facilityStatus' => 'available']);
        $this->booking($this->student(), $court, $start);
        $res = $this->api('GET', "facilities/{$court->id}/availability", $q)->assertJson(['status' => 'S', 'available' => false]);
        $this->assertCount(1, $res->json('clashes'));
        $this->api('GET', "facilities/{$court->id}/availability", ['startDateTime' => 'abc', 'endDateTime' => 'x'])->assertStatus(422)->assertJson(['status' => 'E']);
        $this->api('GET', "facilities/{$court->id}/availability", ['startDateTime' => $q['endDateTime'], 'endDateTime' => $q['startDateTime']])->assertStatus(422);
        $this->api('GET', 'facilities/999999/availability', $q)->assertJson(['status' => 'F']);
    }

    public function test_05_a_court_inside_a_booked_hall_is_not_available(): void
    {
        $court = Facility::whereNotNull('parent_id')->where('status', 'available')->firstOrFail();
        $start = now()->addDays(2)->setTime(10, 0);
        Booking::create(['facility_id' => $court->parent_id, 'booking_type' => 'club', 'start_datetime' => $start, 'end_datetime' => $start->copy()->addHours(2), 'status' => 'confirmed']);
        $this->api('GET', "facilities/{$court->id}/availability", ['startDateTime' => $start->format('Y-m-d H:i:s'), 'endDateTime' => $start->copy()->addHour()->format('Y-m-d H:i:s')])
            ->assertJson(['available' => false]);
    }

    public function test_06_create_booking_for_a_club_event(): void
    {
        $hall = Facility::whereIn('bookable_by', ['club', 'both'])->where('status', 'available')->firstOrFail();
        $event = Event::create(['club_id' => 1, 'title' => 'API venue', 'description' => 'x', 'category' => 'sports', 'start_datetime' => now()->addDays(5)->setTime(14, 0),
            'end_datetime' => now()->addDays(5)->setTime(16, 0), 'quota' => 10, 'budget' => 0, 'merit_points' => 1, 'status' => 'draft']);
        $body = ['facilityId' => $hall->id, 'bookingType' => 'club', 'eventId' => $event->id, 'startDateTime' => $event->start_datetime->format('Y-m-d H:i:s'), 'endDateTime' => $event->end_datetime->format('Y-m-d H:i:s')];
        $res = $this->api('POST', 'bookings', $body)->assertOk()->assertJson(['status' => 'S', 'bookingStatus' => 'pending']);
        $this->assertSame('pending', Booking::find($res->json('bookingId'))->status);
        // The same venue and time again: another club already asked for it
        $this->api('POST', 'bookings', $body)->assertJson(['status' => 'F']);
        // Outside opening hours on one day, unknown facility, past time, personal type: refused
        $this->api('POST', 'bookings', ['startDateTime' => now()->addDays(5)->setTime(3, 0)->format('Y-m-d H:i:s'), 'endDateTime' => now()->addDays(5)->setTime(4, 0)->format('Y-m-d H:i:s')] + $body)->assertJson(['status' => 'F']);
        $this->api('POST', 'bookings', ['facilityId' => 999999] + $body)->assertJson(['status' => 'F']);
        $this->api('POST', 'bookings', ['startDateTime' => now()->subDay()->format('Y-m-d H:i:s')] + $body)->assertStatus(422);
        $this->api('POST', 'bookings', ['bookingType' => 'personal'] + $body)->assertStatus(422);
        $this->api('POST', 'bookings', ['eventId' => 999999] + $body)->assertStatus(422);
    }

    public function test_06_a_student_only_facility_cannot_be_booked_by_a_club(): void
    {
        $studentOnly = Facility::where('bookable_by', 'student')->where('status', 'available')->first();
        if (! $studentOnly) {
            $this->markTestSkipped('No student-only facility in the seed.');
        }
        $event = $this->event();
        $this->api('POST', 'bookings', ['facilityId' => $studentOnly->id, 'bookingType' => 'club', 'eventId' => $event->id,
            'startDateTime' => now()->addDays(6)->setTime(10, 0)->format('Y-m-d H:i:s'), 'endDateTime' => now()->addDays(6)->setTime(11, 0)->format('Y-m-d H:i:s')])
            ->assertJson(['status' => 'F']);
    }

    public function test_07_get_booking_details(): void
    {
        $b = $this->booking($this->student(), $this->facility(), now()->addDay()->setTime(9, 0));
        $this->api('GET', "bookings/{$b->id}")->assertJson(['status' => 'S', 'bookingId' => $b->id, 'studentId' => $b->student_id, 'bookingType' => 'personal', 'bookingStatus' => 'confirmed'])
            ->assertJsonStructure(['facility', 'startDateTime', 'endDateTime']);
        $this->api('GET', 'bookings/999999')->assertJson(['status' => 'F']);
    }

    public function test_08_get_event_details(): void
    {
        $event = $this->event();
        $this->register($event, $this->student());
        $this->api('GET', "events/{$event->id}")->assertJson(['status' => 'S', 'eventId' => $event->id, 'clubId' => 1, 'quota' => 10, 'registered' => 1, 'eventStatus' => 'approved', 'venueBookingId' => $event->venue_booking_id]);
        $this->api('GET', 'events/999999')->assertJson(['status' => 'F']);
    }

    public function test_09_get_merit_summary(): void
    {
        $s = $this->user('tan.meiling');
        $res = $this->api('GET', "students/{$s->id}/merit")->assertJson(['status' => 'S']);
        $this->assertSame((int) \App\Models\MeritRecord::where('student_id', $s->id)->sum('points'), $res->json('totalPoints'));
        $this->assertCount(\App\Models\MeritRecord::where('student_id', $s->id)->count(), $res->json('records'));
        $this->api('GET', 'students/999999/merit')->assertJson(['status' => 'F']);
        $this->api('GET', 'students/'.$this->user('rachel.ooi')->id.'/merit')->assertJson(['status' => 'F']);
    }

    public function test_10_get_equipment_availability(): void
    {
        $res = $this->api('GET', 'equipment/availability')->assertJson(['status' => 'S']);
        $this->assertCount(Equipment::count(), $res->json('items'));
        $res = $this->api('GET', 'equipment/availability', ['category' => 'badminton']);
        $this->assertCount(Equipment::where('category', 'badminton')->count(), $res->json('items'));
        $this->assertNotEmpty($res->json('items'));
    }

    public function test_11_get_active_loans(): void
    {
        $s = $this->student();
        $this->api('GET', "students/{$s->id}/loans")->assertJson(['status' => 'S'])->assertJsonStructure(['loans']);
        $this->api('GET', 'students/999999/loans')->assertJson(['status' => 'F']);
    }

    public function test_every_call_is_logged_on_both_sides(): void
    {
        $log = storage_path('logs/testing/services-'.now()->format('Y-m-d').'.log');
        @unlink($log);
        \App\Support\ServiceClient::get('users/'.$this->student()->id);
        $text = file_get_contents($log);
        $this->assertStringContainsString('GET http://services.test/api/v1/users/', $text);
        $this->assertStringContainsString('received GET /api/v1/users/', $text);
    }

    public function test_the_client_turns_a_dead_service_into_status_e(): void
    {
        \Illuminate\Support\Facades\Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('down'));
        $res = \App\Support\ServiceClient::get('users/1');
        $this->assertSame('E', $res['status']);
        $this->assertStringContainsString('Service unavailable', $res['message']);
    }
}
