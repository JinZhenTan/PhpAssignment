<?php

/*
 * Automated tests: sorting and filtering on list pages (all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 * Every list reads ?sort=key-dir and its own filters. Unknown sort keys are ignored, never passed to SQL.
 */

namespace Tests\Feature;

use App\Models\Club;
use App\Models\User;
use App\Support\ListSort;
use Illuminate\Http\Request;
use Tests\TestCase;

class SortingAndFiltersTest extends TestCase
{
    private const COLUMNS = ['name' => ['Name', 'text'], 'date' => ['Date', 'date']];

    public function test_only_listed_sort_keys_are_accepted(): void
    {
        $ok = ListSort::from(Request::create('/x', 'GET', ['sort' => 'date-desc']), self::COLUMNS, 'name');
        $this->assertSame(['date', 'desc'], [$ok->key, $ok->dir]);

        foreach (['password-asc', 'name-sideways', 'name; drop table users', 'date', ''] as $bad) {
            $sort = ListSort::from(Request::create('/x', 'GET', ['sort' => $bad]), self::COLUMNS, 'name');
            $this->assertSame(['name', 'asc'], [$sort->key, $sort->dir], "'{$bad}' should fall back to the default");
        }
    }

    public function test_a_header_click_flips_the_current_column_and_starts_dates_newest_first(): void
    {
        $sort = ListSort::from(Request::create('/x', 'GET', ['sort' => 'name-asc']), self::COLUMNS, 'name');
        $this->assertSame('name-desc', $sort->toggle('name'));
        $this->assertSame('date-desc', $sort->toggle('date'));
    }

    public function test_the_club_finder_sorts_by_members(): void
    {
        $page = $this->as('aiman.rahman')->get('/clubs?sort=members-desc')->assertOk();
        $biggest = Club::where('status', 'approved')
            ->whereDoesntHave('memberships', fn ($q) => $q->whereHas('student.user', fn ($u) => $u->where('email', 'like', 'aiman.rahman%'))->whereIn('status', ['approved', 'pending']))
            ->withCount(['memberships as n' => fn ($q) => $q->where('status', 'approved')])->orderByDesc('n')->get();
        $page->assertSeeInOrder([$biggest->first()->name, $biggest->last()->name]);
        $page->assertSee('aria-sort="descending"', false);
    }

    public function test_the_user_list_sorts_and_filters_together(): void
    {
        $names = User::where('role', 'student')->orderByDesc('name')->take(3)->pluck('name')->all();
        $this->as('rachel.ooi')->get('/users?role=student&sort=name-desc')->assertOk()->assertSeeInOrder($names);
        $this->as('rachel.ooi')->get('/users?sort=password-asc')->assertOk(); // ignored, not an error
    }

    public function test_the_event_list_can_hide_full_events(): void
    {
        $full = \App\Models\Event::where('status', 'approved')->where('start_datetime', '>', now())
            ->withCount(['registrations as taken' => fn ($q) => $q->where('status', 'registered')])->get()
            ->first(fn ($e) => $e->taken >= $e->quota);
        $this->assertNotNull($full, 'The seed data has a full upcoming event.');

        $this->as('aiman.rahman')->get('/events')->assertSee($full->title);
        $this->as('aiman.rahman')->get('/events?places=open')->assertOk()->assertDontSee($full->title);
    }

    public function test_the_merit_table_filters_by_category_but_totals_stay_whole(): void
    {
        $page = $this->as('aiman.rahman')->get('/merit?category=sports')->assertOk();
        $page->assertSee('Badminton Friendly vs USM')->assertDontSee('Campus Tree Planting')->assertSee('Total, sports');
        $page->assertSee('9 points'); // the summary tile still counts every event
    }

    public function test_fault_reports_filter_by_urgency(): void
    {
        $page = $this->as('siti.nurhaliza')->get('/faults?priority=high')->assertOk();
        foreach (\App\Models\FaultReport::where('status', '!=', 'resolved')->where('priority', '!=', 'high')->with('facility')->get() as $f) {
            $page->assertDontSee(e($f->description), false);
        }
    }

    public function test_borrow_page_filters_by_search_and_stock(): void
    {
        $this->as('aiman.rahman')->get('/borrow?q=racket')->assertOk()->assertSee('Badminton racket')->assertDontSee('Yoga mat');
        $this->as('aiman.rahman')->get('/borrow?q=nothing-like-this')->assertOk()->assertSee('No equipment matches these filters');
    }

    public function test_attendee_filters_keep_the_summary_counts_whole(): void
    {
        $event = \App\Models\Event::whereHas('registrations', fn ($q) => $q->has('attendance'))
            ->whereHas('club.memberships', fn ($q) => $q->where('position', 'president')->whereHas('student.user', fn ($u) => $u->where('email', 'like', 'ong.zixuan%')))->first();
        $this->assertNotNull($event);
        $came = $event->registrations()->has('attendance')->count();

        $page = $this->as('ong.zixuan')->get("/committee/proposals/{$event->id}/attendees?show=absent")->assertOk();
        $page->assertSee('<b>'.$came.'</b>', false);
    }
}
