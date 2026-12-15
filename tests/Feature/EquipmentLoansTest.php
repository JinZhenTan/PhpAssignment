<?php

/*
 * Automated tests: Module 7, Equipment Inventory, and Module 8, Equipment Loans.
 * Author: Ng Wei Hong (Member D)
 * Equipment types, tagged items and consumable stock, loan requests and their limits (Strategy
 * pattern), the loan counter, returns and incidents, overdue loans and automatic borrowing bans.
 */

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\LoanLine;
use App\Models\Restriction;
use App\Models\User;
use App\Patterns\Strategy\ConsumableStrategy;
use App\Patterns\Strategy\LoanPolicy;
use App\Patterns\Strategy\TrackedItemStrategy;
use App\Services\LoanService;
use Tests\TestCase;

class EquipmentLoansTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(today()->setTime(10, 0)); // the counter is open
    }

    /** A student holding nothing, with no ban. */
    private function borrower(int $skip = 0): User
    {
        $loans = app(LoanService::class);

        return $this->freeStudents(40)->filter(fn ($u) => $loans->trackedInUse($u->id) === 0 && $loans->incidents($u->id) === 0)->values()[$skip];
    }

    private function borrow(User $u, array $qty, ?int $bookingId = null)
    {
        return $this->as($u)->post('/borrow', ['qty' => $qty] + ($bookingId ? ['booking_id' => $bookingId] : []));
    }

    private function lastLoan(User $u): EquipmentLoan
    {
        return EquipmentLoan::where('student_id', $u->id)->latest('id')->firstOrFail();
    }

    // ---------- Strategy pattern ----------

    public function test_the_loan_policy_is_chosen_by_the_kind_of_equipment(): void
    {
        $this->assertInstanceOf(TrackedItemStrategy::class, LoanPolicy::for(Equipment::find(1)));
        $this->assertInstanceOf(ConsumableStrategy::class, LoanPolicy::for(Equipment::find(6)));
        $this->assertTrue(LoanPolicy::for(Equipment::find(1))->countsTowardLimit());
        $this->assertTrue(LoanPolicy::for(Equipment::find(1))->needsReturn());
        $this->assertFalse(LoanPolicy::for(Equipment::find(6))->countsTowardLimit());
        $this->assertFalse(LoanPolicy::for(Equipment::find(6))->needsReturn());
        $this->assertSame(EquipmentItem::where('equipment_id', 1)->where('status', 'available')->count(), LoanPolicy::for(Equipment::find(1))->available(Equipment::find(1)));
        $this->assertSame(Equipment::find(6)->stock_quantity, LoanPolicy::for(Equipment::find(6))->available(Equipment::find(6)));
    }

    // ---------- Module 8: requests ----------

    public function test_request_reserves_items_and_stock(): void
    {
        $u = $this->borrower();
        $stock = Equipment::find(6)->stock_quantity;
        $this->borrow($u, [1 => 2, 6 => 1])->assertRedirect('/loans');
        $loan = $this->lastLoan($u);
        $this->assertSame('requested', $loan->status);
        $this->assertSame(today()->setTime(22, 0)->toDateTimeString(), $loan->due_at->toDateTimeString());
        $this->assertSame(2, $loan->lines()->whereNotNull('item_id')->count());
        $this->assertSame(['reserved', 'reserved'], EquipmentItem::whereIn('id', $loan->lines()->pluck('item_id')->filter())->pluck('status')->all());
        $this->assertSame($stock - 1, Equipment::find(6)->stock_quantity);
        $this->as($u)->get('/loans')->assertOk()->assertSee('Badminton racket');
    }

    public function test_request_limits(): void
    {
        $u = $this->borrower();
        $this->borrow($u, [1 => 0])->assertSessionHasErrors('loan'); // nothing chosen
        $this->borrow($u, [1 => 3])->assertSessionHasErrors('loan'); // max 2 per loan
        $this->borrow($u, [1 => 2, 2 => 1])->assertSessionHasErrors('loan'); // 3 tagged items
        $this->assertStringContainsString('tagged items', session('errors')->first('loan'));
        $this->borrow($u, [999 => 1])->assertSessionHasErrors('loan');
        $this->borrow($u, [1 => 50])->assertSessionHasErrors('qty.1');
        $this->borrow($u, [6 => 1, 7 => 1, 10 => 2])->assertRedirect('/loans'); // consumables do not count
        $this->borrow($u, [1 => 2])->assertRedirect('/loans');
        $this->borrow($u, [2 => 1])->assertSessionHasErrors('loan'); // already holding 2
    }

    public function test_not_more_than_is_on_the_shelf(): void
    {
        [$a, $b] = [$this->borrower(0), $this->borrower(1)];
        Equipment::find(6)->update(['stock_quantity' => 1]);
        $this->borrow($a, [6 => 1])->assertRedirect('/loans');
        $this->borrow($b, [6 => 1])->assertSessionHasErrors('loan');
        EquipmentItem::where('equipment_id', 5)->where('status', 'available')->skip(1)->take(10)->get()->each->update(['status' => 'damaged']);
        $this->borrow($b, [5 => 2])->assertSessionHasErrors('loan');
        $this->assertStringContainsString('Only 1', session('errors')->first('loan'));
    }

    public function test_requests_close_after_the_return_time(): void
    {
        $this->travelTo(today()->setTime(22, 30));
        $u = $this->borrower();
        $this->borrow($u, [1 => 1])->assertSessionHasErrors('loan');
        $this->assertStringContainsString('closed', session('errors')->first('loan'));
    }

    public function test_a_borrowing_ban_stops_requests(): void
    {
        $u = $this->borrower();
        Restriction::create(['user_id' => $u->id, 'type' => 'borrowing_ban', 'status' => 'active', 'reason' => 'Lost a racket', 'start_date' => today(), 'end_date' => today()->addDays(7)]);
        $this->borrow($u, [1 => 1])->assertSessionHasErrors('loan');
        $this->assertStringContainsString('Lost a racket', session('errors')->first('loan'));
        $this->as($u)->get('/borrow')->assertOk()->assertSee('Lost a racket');
    }

    public function test_a_loan_linked_to_a_booking_is_due_when_the_booking_ends(): void
    {
        $u = $this->borrower();
        $court = $this->facility();
        $b = $this->booking($u, $court, today()->setTime(18, 0), 2);
        $this->borrow($u, [1 => 2], $b->id)->assertRedirect('/loans');
        $this->assertSame(today()->setTime(20, 0)->toDateTimeString(), $this->lastLoan($u)->due_at->toDateTimeString());
        $this->as($u)->get("/bookings/{$b->id}")->assertOk()->assertSee('Badminton racket');
    }

    public function test_only_your_own_confirmed_booking_can_be_linked(): void
    {
        [$u, $other] = [$this->borrower(0), $this->borrower(1)];
        $theirs = $this->booking($other, $this->facility(), today()->setTime(18, 0));
        $this->borrow($u, [1 => 1], $theirs->id)->assertSessionHasErrors('loan');
        $cancelled = $this->booking($u, $this->facility(), today()->setTime(19, 0), 1, 'cancelled');
        $this->borrow($u, [1 => 1], $cancelled->id)->assertSessionHasErrors('loan');
        $this->borrow($u, [1 => 1], 999999)->assertSessionHasErrors('loan');
    }

    public function test_a_loan_cannot_be_linked_to_a_booking_on_a_later_day(): void
    {
        $u = $this->borrower();
        $court = $this->facility();
        $later = $this->booking($u, $court, $this->freeSlot($court, 4, 2, $u), 2);
        $this->borrow($u, [1 => 2], $later->id)->assertSessionHasErrors('loan');
        $this->assertSame(0, EquipmentLoan::where('student_id', $u->id)->where('booking_id', $later->id)->count(),
            'A racket collected today would stay out for days until a booking later in the week ends.');
    }

    public function test_the_student_cancels_a_request_and_everything_goes_back(): void
    {
        $u = $this->borrower();
        $stock = Equipment::find(6)->stock_quantity;
        $this->borrow($u, [1 => 1, 6 => 1]);
        $loan = $this->lastLoan($u);
        $item = $loan->lines()->whereNotNull('item_id')->first()->item;
        $this->as($u)->post("/loans/{$loan->id}/cancel")->assertSessionHas('status');
        $this->assertSame('cancelled', $loan->fresh()->status);
        $this->assertSame('available', $item->fresh()->status);
        $this->assertSame($stock, Equipment::find(6)->stock_quantity);
        $this->as($u)->post("/loans/{$loan->id}/cancel")->assertSessionHasErrors('loan');
    }

    // ---------- Module 8: the counter ----------

    public function test_collect_and_return_in_good_condition(): void
    {
        $u = $this->borrower();
        $this->borrow($u, [1 => 2, 6 => 1]);
        $loan = $this->lastLoan($u);
        $this->as('siti.nurhaliza')->get('/counter')->assertOk()->assertSee($u->name);
        $this->as('siti.nurhaliza')->post("/counter/{$loan->id}/collect")->assertSessionHas('status');
        $loan->refresh();
        $this->assertSame('collected', $loan->status);
        $this->assertSame($this->user('siti.nurhaliza')->id, $loan->handled_by);
        $lines = $loan->lines()->whereNotNull('item_id')->get();
        $this->assertSame(['on_loan', 'on_loan'], $lines->map(fn ($l) => $l->item->status)->all());
        $this->as('siti.nurhaliza')->post("/counter/{$loan->id}/collect")->assertSessionHasErrors('loan'); // twice

        $this->as('siti.nurhaliza')->post("/counter/lines/{$lines[0]->id}/return", ['condition' => 'good'])->assertSessionHas('status');
        $this->assertSame('collected', $loan->fresh()->status); // one still out
        $this->as('siti.nurhaliza')->post("/counter/lines/{$lines[1]->id}/return", ['condition' => 'good'])->assertSessionHas('status');
        $this->assertSame('returned', $loan->fresh()->status);
        $this->assertSame('available', $lines[1]->item->fresh()->status);
        $this->as('siti.nurhaliza')->post("/counter/lines/{$lines[1]->id}/return", ['condition' => 'good'])->assertSessionHasErrors('loan');
    }

    public function test_a_consumable_only_loan_closes_on_collection(): void
    {
        $u = $this->borrower();
        $this->borrow($u, [6 => 1]);
        $loan = $this->lastLoan($u);
        $this->as('siti.nurhaliza')->post("/counter/{$loan->id}/collect")->assertSessionHas('status');
        $this->assertSame('returned', $loan->fresh()->status);
    }

    public function test_an_expired_request_cannot_be_collected_and_is_swept(): void
    {
        $u = $this->borrower();
        $this->borrow($u, [1 => 1]);
        $loan = $this->lastLoan($u);
        $item = $loan->lines()->first()->item;
        $this->travelTo(today()->setTime(22, 30));
        $this->as('siti.nurhaliza')->post("/counter/{$loan->id}/collect")->assertSessionHasErrors('loan');
        $this->as('siti.nurhaliza')->get('/counter')->assertOk(); // runs the sweep
        $this->assertSame('cancelled', $loan->fresh()->status);
        $this->assertSame('available', $item->fresh()->status);
        $this->assertSame('Equipment request expired', $this->notices($u)->last()['title']);
    }

    public function test_damage_and_late_returns_are_incidents_and_three_bring_a_ban(): void
    {
        $u = $this->borrower();
        $loans = app(LoanService::class);
        // Two earlier late returns
        foreach ([1, 2] as $d) {
            EquipmentLoan::create(['student_id' => $u->id, 'status' => 'returned', 'requested_at' => now()->subDays($d), 'collected_at' => now()->subDays($d),
                'due_at' => now()->subDays($d)->setTime(12, 0), 'returned_at' => now()->subDays($d)->setTime(15, 0)]);
        }
        $this->assertSame(2, $loans->incidents($u->id));
        $this->borrow($u, [1 => 1]);
        $loan = $this->lastLoan($u);
        $this->as('siti.nurhaliza')->post("/counter/{$loan->id}/collect");
        $line = $loan->lines()->first();
        $this->as('siti.nurhaliza')->post("/counter/lines/{$line->id}/return", ['condition' => 'damaged'])->assertSessionHasErrors('note');
        $this->as('siti.nurhaliza')->post("/counter/lines/{$line->id}/return", ['condition' => 'damaged', 'note' => 'Strings broken'])->assertSessionHas('status');
        $this->assertSame('damaged', $line->item->fresh()->status);
        $this->assertSame('Strings broken', $line->item->fresh()->condition_note);
        $this->assertTrue($u->hasActiveBan('borrowing_ban'));
        $this->assertStringContainsString('Automatic: 3', Restriction::where('user_id', $u->id)->where('type', 'borrowing_ban')->latest('id')->value('reason'));
        $this->assertTrue($this->notices($u)->contains('title', 'Borrowing is stopped'));
    }

    public function test_a_collected_loan_past_its_due_time_becomes_overdue(): void
    {
        $u = $this->borrower();
        $this->borrow($u, [1 => 1]);
        $loan = $this->lastLoan($u);
        $this->as('siti.nurhaliza')->post("/counter/{$loan->id}/collect");
        $this->travelTo(today()->setTime(23, 0));
        $this->as($u)->get('/loans')->assertOk();
        $this->assertSame('overdue', $loan->fresh()->status);
        $this->assertSame('overdue', $loan->lines()->first()->item->status);
        $this->assertSame('Equipment overdue', $this->notices($u)->last()['title']);
        // Returned late: counts as an incident
        $line = $loan->lines()->first();
        $this->as('siti.nurhaliza')->post("/counter/lines/{$line->id}/return", ['condition' => 'good'])->assertSessionHas('status');
        $this->assertSame('returned', $loan->fresh()->status);
        $this->assertSame('available', $line->item->fresh()->status);
        $this->assertSame(1, app(LoanService::class)->incidents($u->id));
    }

    public function test_a_student_cannot_cancel_someone_elses_request(): void
    {
        [$a, $b] = [$this->borrower(0), $this->borrower(1)];
        $this->borrow($a, [1 => 1]);
        $this->as($b)->post('/loans/'.$this->lastLoan($a)->id.'/cancel')->assertNotFound();
        $this->assertSame('requested', $this->lastLoan($a)->status);
    }

    // ---------- Module 7: inventory ----------

    public function test_staff_add_types_items_and_stock(): void
    {
        $this->as('siti.nurhaliza')->post('/equipment/types', ['name' => 'Volleyball', 'category' => 'basketball', 'is_tracked' => 1, 'max_per_loan' => 2])->assertSessionHas('status');
        $ball = Equipment::where('name', 'Volleyball')->firstOrFail();
        $this->as('siti.nurhaliza')->post('/equipment/types', ['name' => 'Volleyball', 'category' => 'basketball', 'is_tracked' => 1, 'max_per_loan' => 2])->assertSessionHasErrors('name');
        $this->as('siti.nurhaliza')->post('/equipment/types', ['name' => 'X', 'category' => 'space', 'is_tracked' => 1, 'max_per_loan' => 2])->assertSessionHasErrors('category');

        $this->as('siti.nurhaliza')->post("/equipment/{$ball->id}/items", ['prefix' => 'VB', 'count' => 3])->assertSessionHas('status');
        $this->assertSame(3, EquipmentItem::where('equipment_id', $ball->id)->where('status', 'available')->count());
        $this->as('siti.nurhaliza')->post("/equipment/{$ball->id}/items", ['prefix' => 'V-1', 'count' => 3])->assertSessionHasErrors('prefix');
        $this->as('siti.nurhaliza')->post("/equipment/{$ball->id}/items", ['prefix' => 'VB', 'count' => 2])->assertSessionHas('status');
        $codes = EquipmentItem::where('equipment_id', $ball->id)->pluck('item_code');
        $this->assertSame($codes->count(), $codes->unique()->count(), 'Item codes must not repeat');
        $this->as('siti.nurhaliza')->post("/equipment/{$ball->id}/restock", ['add' => 5])->assertStatus(422); // tagged items are added one by one

        $this->as('siti.nurhaliza')->post('/equipment/6/restock', ['add' => 10])->assertSessionHas('status');
        $before = Equipment::find(6)->stock_quantity;
        $this->as('siti.nurhaliza')->post('/equipment/6/restock', ['add' => -1000])->assertSessionHasErrors('item');
        $this->assertSame($before, Equipment::find(6)->stock_quantity);
        $this->as('siti.nurhaliza')->post('/equipment/6/items', ['prefix' => 'SC', 'count' => 1])->assertStatus(422);
    }

    public function test_staff_update_an_item_but_not_one_out_on_loan(): void
    {
        $item = EquipmentItem::where('equipment_id', 8)->where('status', 'available')->firstOrFail();
        $this->as('siti.nurhaliza')->put("/equipment/items/{$item->id}", ['status' => 'retired', 'condition_note' => 'Torn'])->assertSessionHas('status');
        $this->assertSame('retired', $item->fresh()->status);
        $out = EquipmentItem::where('status', 'on_loan')->firstOrFail();
        $this->as('siti.nurhaliza')->put("/equipment/items/{$out->id}", ['status' => 'available'])->assertSessionHasErrors('item');
        $this->assertSame('on_loan', $out->fresh()->status);
        $this->as('siti.nurhaliza')->put("/equipment/items/{$item->id}", ['status' => 'on_loan'])->assertSessionHasErrors('status');
    }

    public function test_inventory_page_and_availability_service_agree(): void
    {
        $this->as('siti.nurhaliza')->get('/equipment')->assertOk()->assertSee('Badminton racket');
        $res = $this->api('GET', 'equipment/availability', ['category' => 'badminton']);
        $racket = collect($res->json('items'))->firstWhere('name', 'Badminton racket');
        $this->assertSame(EquipmentItem::where('equipment_id', 1)->where('status', 'available')->count(), $racket['availableQty']);
    }
}
