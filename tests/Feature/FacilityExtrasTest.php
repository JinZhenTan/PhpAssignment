<?php

/*
 * Automated tests: Modules 3 and 4 additions (Member B).
 * Author: Tan Jin Zhen (Member B)
 * Planned maintenance closures, "Tell me if it frees up" on a taken slot,
 * "Me too" on a fault already reported, and the repair note and after photo.
 */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\FacilityClosure;
use App\Models\FaultReport;
use App\Models\SlotWatch;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FacilityExtrasTest extends TestCase
{
    private array $before = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->before = glob(public_path('uploads/*/*.jpg')) ?: [];
    }

    protected function tearDown(): void
    {
        foreach (array_diff(glob(public_path('uploads/*/*.jpg')) ?: [], $this->before) as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    private function book(User $u, Facility $f, $start, int $hours = 1)
    {
        return $this->as($u)->post("/facilities/{$f->id}/book", ['date' => $start->toDateString(), 'start' => $start->format('H:i'), 'hours' => $hours]);
    }

    private function noticeCount(User $u, string $title): int
    {
        return $u->notifications()->where('data', 'like', '%"'.$title.'"%')->count();
    }

    private function closure(Facility $f, $start, $end, string $reason = 'Floor repainting')
    {
        return $this->as('siti.nurhaliza')->post("/facilities/{$f->id}/closures", [
            'start_date' => $start->toDateString(), 'start_time' => $start->format('H:i'),
            'end_date' => $end->toDateString(), 'end_time' => $end->format('H:i'), 'reason' => $reason,
        ]);
    }

    // ---------- Planned maintenance closures ----------

    public function test_a_closure_cancels_bookings_inside_it_and_blocks_new_ones(): void
    {
        [$u, $other] = $this->freeStudents(2)->all();
        $court = $this->facility();
        $slot = $this->freeSlot($court, 2, 1, $u);
        $this->book($u, $court, $slot)->assertRedirect();
        $booking = Booking::where('student_id', $u->id)->where('start_datetime', $slot)->firstOrFail();

        $this->closure($court, $slot->copy()->startOfDay()->setTime(8, 0), $slot->copy()->setTime(22, 0))->assertSessionHas('status');
        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame(1, $this->noticeCount($u, 'Booking cancelled'));
        $this->assertSame('available', $court->fresh()->status); // never switched off, so it reopens by itself

        // Nobody can book inside the window, and the slot page says why.
        $this->book($other, $court, $slot)->assertSessionHasErrors('booking');
        $this->assertStringContainsString('Closed for maintenance', (string) session('errors')->first('booking'));
        $this->as($other)->get("/facilities/{$court->id}/book?date=".$slot->toDateString())->assertOk()->assertSee('Maintenance')->assertSee('Floor repainting');

        // Outside the window it books as normal.
        $next = $this->freeSlot($court, 5, 1, $other);
        $this->book($other, $court, $next)->assertRedirect();
        $this->assertTrue(Booking::where('student_id', $other->id)->where('start_datetime', $next)->where('status', 'confirmed')->exists());
    }

    public function test_closure_rules_and_removing_one(): void
    {
        $court = $this->facility();
        $day = now()->addDays(3)->startOfDay();
        $this->closure($court, $day->copy()->setTime(12, 0), $day->copy()->setTime(10, 0))->assertSessionHasErrors('closure');
        $this->closure($court, now()->subDay(), now()->addDay())->assertSessionHasErrors('start_date');
        $this->closure($court, $day->copy()->setTime(8, 0), $day->copy()->setTime(12, 0), 'x')->assertSessionHasErrors('reason');
        $this->closure($court, $day->copy()->setTime(8, 0), $day->copy()->setTime(12, 0))->assertSessionHas('status');
        $this->closure($court, $day->copy()->setTime(11, 0), $day->copy()->setTime(14, 0))->assertSessionHasErrors('closure'); // overlaps
        $closure = FacilityClosure::where('facility_id', $court->id)->firstOrFail();

        // Students cannot plan closures; staff see and remove them.
        $this->as($this->freeStudents()->first())->post("/facilities/{$court->id}/closures", [])->assertForbidden();
        $this->as('siti.nurhaliza')->get("/facilities/{$court->id}/edit")->assertOk()->assertSee('Planned closures')->assertSee('Floor repainting');
        $this->as('siti.nurhaliza')->post("/facilities/{$court->id}/closures/{$closure->id}/delete")->assertSessionHas('status');
        $this->assertNull($closure->fresh());
    }

    public function test_the_availability_service_reports_closures(): void
    {
        $hall = Facility::find(12);
        $day = now()->addDays(6)->startOfDay();
        $this->closure($hall, $day->copy()->setTime(8, 0), $day->copy()->setTime(22, 0))->assertSessionHas('status');
        $q = http_build_query(['requestID' => 'test-closure', 'timeStamp' => now()->format('Y-m-d H:i:s'),
            'startDateTime' => $day->format('Y-m-d').' 10:00:00', 'endDateTime' => $day->format('Y-m-d').' 12:00:00']);
        $res = $this->withHeader('X-API-KEY', (string) \App\Support\CampusSettings::get('api_key'))->getJson('/api/v1/facilities/12/availability?'.$q);
        $res->assertOk();
        $this->assertFalse($res->json('available'));
        $this->assertSame('Floor repainting', $res->json('maintenance.0.reason'));
    }

    // ---------- Tell me if it frees up ----------

    public function test_a_waiting_student_hears_when_a_taken_slot_frees_up(): void
    {
        [$holder, $waiter] = $this->freeStudents(2)->all();
        $court = $this->facility();
        $slot = $this->freeSlot($court, 3, 1, $holder);
        $this->book($holder, $court, $slot)->assertRedirect();
        $booking = Booking::where('student_id', $holder->id)->where('start_datetime', $slot)->firstOrFail();

        // A free slot cannot be watched; a taken one can, once.
        $free = $this->freeSlot($court, 4, 1, $waiter);
        $this->as($waiter)->post("/facilities/{$court->id}/watch", ['date' => $free->toDateString(), 'start' => $free->format('H:i')])->assertSessionHasErrors('booking');
        $this->as($waiter)->post("/facilities/{$court->id}/watch", ['date' => $slot->toDateString(), 'start' => $slot->format('H:i')])->assertSessionHas('status');
        $this->as($waiter)->post("/facilities/{$court->id}/watch", ['date' => $slot->toDateString(), 'start' => $slot->format('H:i')])->assertSessionHas('status');
        $this->assertSame(1, SlotWatch::where('student_id', $waiter->id)->count());
        $this->as($waiter)->get("/facilities/{$court->id}/book?date=".$slot->toDateString())->assertSee('Waiting');
        $this->as($waiter)->get('/bookings')->assertSee('Waiting for a slot');

        $this->as($holder)->post("/bookings/{$booking->id}/cancel")->assertRedirect('/bookings');
        $this->assertSame(1, $this->noticeCount($waiter, 'A slot you wanted is free'));
        $this->assertNotNull(SlotWatch::where('student_id', $waiter->id)->first()->notified_at);
        $this->assertSame(0, $this->noticeCount($holder, 'A slot you wanted is free'));
    }

    public function test_a_student_stops_waiting_and_cannot_touch_others_watches(): void
    {
        [$holder, $waiter, $stranger] = $this->freeStudents(3)->all();
        $court = $this->facility();
        $slot = $this->freeSlot($court, 3, 1, $holder);
        $this->book($holder, $court, $slot)->assertRedirect();
        $this->as($waiter)->post("/facilities/{$court->id}/watch", ['date' => $slot->toDateString(), 'start' => $slot->format('H:i')]);
        $watch = SlotWatch::where('student_id', $waiter->id)->firstOrFail();

        $this->as($stranger)->post("/watches/{$watch->id}/delete")->assertNotFound();
        $this->as($waiter)->post("/watches/{$watch->id}/delete")->assertSessionHas('status');
        $this->assertNull($watch->fresh());
    }

    // ---------- Me too, repair note and after photo ----------

    public function test_me_too_adds_to_an_open_report_instead_of_a_new_one(): void
    {
        [$reporter, $second] = $this->freeStudents(2)->all();
        $court = $this->facility();
        $fault = FaultReport::create(['facility_id' => $court->id, 'reported_by' => $reporter->id, 'description' => 'Net is torn in the middle.', 'priority' => 'medium', 'status' => 'open']);

        $this->as($second)->get('/faults/new?facility='.$court->id)->assertOk()->assertSee('Already reported here')->assertSee('Net is torn in the middle.');
        $this->as($second)->post("/faults/{$fault->id}/me-too")->assertSessionHas('status');
        $this->as($second)->post("/faults/{$fault->id}/me-too")->assertSessionHas('status'); // counted once
        $this->assertSame(1, $fault->supporters()->count());
        $this->as($reporter)->post("/faults/{$fault->id}/me-too")->assertSessionHasErrors('support');
        $this->as('siti.nurhaliza')->get('/faults')->assertSee('+1 me too');

        // The supporter sees it under their reports.
        $this->as($second)->get('/faults/new')->assertSee('You said Me too');
    }

    public function test_mark_fixed_with_a_note_and_photo_tells_everyone(): void
    {
        [$reporter, $second] = $this->freeStudents(2)->all();
        $court = $this->facility();
        $fault = FaultReport::create(['facility_id' => $court->id, 'reported_by' => $reporter->id, 'description' => 'Two lights are flickering.', 'priority' => 'low', 'status' => 'in_progress']);
        $fault->supporters()->attach($second->id);

        $this->as('siti.nurhaliza')->post("/faults/{$fault->id}/resolve", [
            'repair_note' => 'Replaced both light tubes',
            'repair_image' => UploadedFile::fake()->image('after.jpg', 640, 480),
        ])->assertSessionHas('status');
        $fault->refresh();
        $this->assertSame('resolved', $fault->status);
        $this->assertSame('Replaced both light tubes', $fault->repair_note);
        $this->assertMatchesRegularExpression('#^repairs/[A-Za-z0-9]{32}\.jpg$#', $fault->repair_image_path);
        $this->assertFileExists(public_path('uploads/'.$fault->repair_image_path));
        foreach ([$reporter, $second] as $u) {
            $this->assertSame(1, $this->noticeCount($u, 'Fault fixed'));
        }
        $this->as($reporter)->get('/faults/new?status=resolved')->assertSee('Replaced both light tubes');
        $this->as($second)->post("/faults/{$fault->id}/me-too")->assertSessionHasErrors('support');

        // Not a picture: nothing changes.
        $open = FaultReport::create(['facility_id' => $court->id, 'reported_by' => $reporter->id, 'description' => 'Door handle is loose.', 'priority' => 'low', 'status' => 'open']);
        $this->as('siti.nurhaliza')->post("/faults/{$open->id}/resolve", ['repair_image' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])->assertSessionHasErrors('repair_image');
        $this->assertSame('open', $open->fresh()->status);
    }
}
