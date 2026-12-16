<?php

/*
 * Automated tests: features shared by all modules.
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 * Dashboards, notifications, the calendar and its export, reports, the web-services monitor,
 * System settings, and output safety (HTML, JavaScript and CSV).
 */

namespace Tests\Feature;

use App\Models\Club;
use App\Models\Equipment;
use App\Support\CampusSettings;
use App\Support\Csv;
use App\Support\Notify;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SharedFeaturesTest extends TestCase
{
    public function test_every_role_has_a_dashboard(): void
    {
        $this->as('aiman.rahman')->get('/')->assertOk()->assertSee('Aiman');
        $this->as('tan.meiling')->get('/')->assertOk();
        $this->as('lee.chonghao')->get('/')->assertOk();
        $this->as('siti.nurhaliza')->get('/')->assertOk();
        $this->as('rachel.ooi')->get('/')->assertOk();
    }

    public function test_the_student_overview_shows_the_summary_schedule_and_event_cards(): void
    {
        $page = $this->as('aiman.rahman')->get('/')->assertOk()
            ->assertSee('Next booking')->assertSee('Merit this semester')->assertSee('Coming up')->assertSee('Events you can join');
        $event = \App\Models\Event::where('status', 'approved')->where('start_datetime', '>', now())->orderBy('start_datetime')->first();
        $page->assertSee($event->title)->assertSee(route('events.show', $event), false);

        // A student with nothing booked is told what to do instead of seeing empty boxes.
        $this->as('ong.zixuan')->get('/')->assertOk()->assertSee('None booked')->assertSee('Nothing out');
    }

    // ---------- Notifications ----------

    public function test_notifications_list_open_and_mark_read(): void
    {
        $u = $this->user('aiman.rahman');
        DB::table('notifications')->where('notifiable_id', $u->id)->update(['read_at' => now()]);
        Notify::user($u, 'Test notice', 'Body text here', 'bookings.mine');
        $n = $u->unreadNotifications()->firstOrFail();
        $this->as($u)->get('/')->assertSee('class="bell-count"', false);
        $this->as($u)->get('/notifications')->assertOk()->assertSee('Test notice')->assertSee('Body text here');
        $this->as($u)->get('/notifications?tab=unread')->assertOk()->assertSee('Test notice');
        $this->as($u)->get("/notifications/{$n->id}")->assertRedirect(route('bookings.mine'));
        $this->assertNotNull($n->fresh()->read_at);
    }

    public function test_a_notice_opens_only_for_its_owner_and_survives_a_missing_route(): void
    {
        $u = $this->user('aiman.rahman');
        Notify::user($u, 'Odd notice', 'x', 'route.that.does.not.exist');
        Notify::user($u, 'Bad params', 'x', 'events.ticket'); // a route that needs a parameter
        $odd = $u->notifications()->where('data->title', 'Odd notice')->firstOrFail();
        $bad = $u->notifications()->where('data->title', 'Bad params')->firstOrFail();
        $this->as('wong.jiahui')->get("/notifications/{$odd->id}")->assertNotFound();
        $this->as($u)->get("/notifications/{$odd->id}")->assertRedirect(route('notifications.index'));
        $this->as($u)->get("/notifications/{$bad->id}")->assertRedirect(route('notifications.index'));
        $this->as($u)->get('/notifications/not-a-uuid')->assertNotFound();
    }

    public function test_mark_all_read(): void
    {
        $u = $this->user('aiman.rahman');
        Notify::user($u, 'One', 'x');
        Notify::user($u, 'Two', 'x');
        $this->as($u)->post('/notifications/read-all')->assertRedirect();
        $this->assertSame(0, $u->unreadNotifications()->count());
    }

    public function test_committee_notices_go_to_the_committee_only_once_each(): void
    {
        Notify::committee(Club::find(1), 'Committee only', 'x');
        foreach (['tan.meiling', 'arjun.nair', 'chong.kaixuan'] as $h) {
            $this->assertSame(1, $this->notices($this->user($h))->where('title', 'Committee only')->count());
        }
        $member = \App\Models\ClubMembership::where('club_id', 1)->where('position', 'member')->where('status', 'approved')->value('student_id');
        $this->assertSame(0, $this->notices($member)->where('title', 'Committee only')->count());
    }

    // ---------- Calendar ----------

    public function test_calendar_views_and_no_ics_export(): void
    {
        $u = $this->freeStudents()->first();
        $court = $this->facility();
        $slot = $this->freeSlot($court, 1, 1, $u);
        $this->booking($u, $court, $slot);
        $this->as($u)->get('/calendar')->assertOk();
        $this->as($u)->get('/calendar?month=2027-02')->assertOk();
        $this->as($u)->get('/calendar?month=garbage')->assertOk();
        $this->as($u)->get('/calendar')->assertSee($court->name)->assertDontSee('Export .ics');
        // The .ics export was removed on request.
        $this->as($u)->get('/calendar/export')->assertNotFound();
        foreach (['siti.nurhaliza', 'rachel.ooi', 'lee.chonghao', 'tan.meiling'] as $h) {
            $this->as($h)->get('/calendar')->assertOk();
        }
    }

    // ---------- Reports ----------

    public function test_reports_by_role_and_csv_export(): void
    {
        $this->as('rachel.ooi')->get('/reports')->assertOk()->assertSee('Clubs')->assertSee('Events');
        $this->as('siti.nurhaliza')->get('/reports')->assertOk();
        foreach (['facilities', 'events', 'equipment', 'faults', 'clubs'] as $s) {
            $csv = $this->as('rachel.ooi')->get("/reports?export={$s}");
            $csv->assertOk();
            $this->assertStringStartsWith("\u{FEFF}", $csv->streamedContent());
        }
        $this->as('siti.nurhaliza')->get('/reports?export=clubs')->assertNotFound();
        $this->as('siti.nurhaliza')->get('/reports?export=users')->assertNotFound();
        $this->as('siti.nurhaliza')->get('/reports?export=faults')->assertOk();
    }

    public function test_reports_and_messages_read_as_plain_words(): void
    {
        $this->as('rachel.ooi')->get('/reports')->assertOk()->assertSee('Table tennis')->assertDontSee('ping_pong')->assertDontSee('badminton_court');
        $aiman = $this->user('aiman.rahman');
        $this->as('rachel.ooi')->get("/users/{$aiman->id}")->assertOk()->assertSee('1 loan out')->assertDontSee('loan(s)');
        $this->as('tan.meiling')->get('/committee/members')->assertOk()->assertDontSee('request(s)');
        foreach (['/', '/committee/members', '/events'] as $page) {
            $this->assertStringNotContainsString('(s)', strip_tags($this->as('tan.meiling')->get($page)->getContent()));
        }
    }

    public function test_the_menu_folds_behind_a_button_on_phones_and_sign_out_is_labelled(): void
    {
        $this->as('aiman.rahman')->get('/')->assertOk()
            ->assertSee('aria-controls="main-nav"', false)->assertSee('id="main-nav"', false)->assertSee('aria-label="Sign out"', false);
    }

    public function test_report_period_is_checked(): void
    {
        $this->as('rachel.ooi')->get('/reports?from=2026-12-01&to=2026-11-01')->assertOk(); // swapped, not an error
        $this->as('rachel.ooi')->get('/reports?from=2020-01-01&to=2026-12-01')->assertOk(); // capped at a year
        $this->as('rachel.ooi')->get('/reports?from=junk&to=2026-13-45')->assertOk();
    }

    // ---------- Web services monitor ----------

    public function test_services_monitor_and_live_check(): void
    {
        $this->as('rachel.ooi')->get('/services')->assertOk()->assertSee('getUserInfo')->assertSee('getActiveLoans');
        $this->as('rachel.ooi')->get('/services?days=7&only=E')->assertOk();
        $this->as('rachel.ooi')->post('/services/check')->assertRedirect();
        $this->assertStringStartsWith('9 of 9', session('status'));
    }

    // ---------- System settings ----------

    private function settingsForm(array $rules = []): array
    {
        $form = ['equipment_counter' => CampusSettings::get('equipment_counter'), 'loan_return_time' => '22:00',
            'facility_types' => collect(CampusSettings::get('facility_types'))->map(fn ($l, $k) => "$k = $l")->implode("\n"),
            'equipment_categories' => collect(CampusSettings::get('equipment_categories'))->map(fn ($l, $k) => "$k = $l")->implode("\n")];
        foreach (array_keys(\App\Http\Controllers\SettingsController::RULES) as $k) {
            $form['rules'][$k] = $rules[$k] ?? CampusSettings::rule($k);
        }

        return $form;
    }

    public function test_settings_change_the_rules_the_modules_use(): void
    {
        $this->as('rachel.ooi')->get('/settings')->assertOk();
        $this->as('rachel.ooi')->put('/settings', $this->settingsForm(['loan_max_tracked_items' => 3, 'founding_members_min' => 3]))->assertSessionHas('status');
        $this->assertSame(3, CampusSettings::rule('loan_max_tracked_items'));
        $this->assertSame(3, CampusSettings::rule('founding_members_min'));
        $this->assertSame(1, CampusSettings::rule('bookings_per_type_per_day')); // keys not on the form keep their default
        $this->travelTo(today()->setTime(10, 0));
        $u = $this->freeStudents(40)->first(fn ($s) => app(\App\Services\LoanService::class)->trackedInUse($s->id) === 0);
        $this->as($u)->post('/borrow', ['qty' => [1 => 2, 2 => 1]])->assertRedirect('/loans');
    }

    public function test_settings_are_validated(): void
    {
        $this->as('rachel.ooi')->put('/settings', $this->settingsForm(['noshow_limit' => 0]))->assertSessionHasErrors('rules.noshow_limit');
        $this->as('rachel.ooi')->put('/settings', ['loan_return_time' => '25:00'] + $this->settingsForm())->assertSessionHasErrors('loan_return_time');
        $form = $this->settingsForm();
        $form['facility_types'] = 'room = Room';
        $this->as('rachel.ooi')->put('/settings', $form)->assertSessionHasErrors('facility_types'); // courts still use their types
        $form = $this->settingsForm();
        $form['equipment_categories'] .= "\nswimming = Swimming";
        $this->as('rachel.ooi')->put('/settings', $form)->assertSessionHas('status');
        $this->assertSame('Swimming', CampusSettings::get('equipment_categories.swimming'));
        $this->assertNull(CampusSettings::get('api_key_from_file'));
        $this->assertNotEmpty(CampusSettings::get('api_key')); // never written to the file
    }

    // ---------- Housekeeping on page loads ----------

    public function test_housekeeping_runs_once_at_a_time_and_never_breaks_a_page(): void
    {
        $this->assertSame(5, \App\Support\Housekeeping::run('demo', fn () => 5));
        $held = \Illuminate\Support\Facades\Cache::lock('housekeeping:demo', 60);
        $held->get();
        $this->assertSame(0, \App\Support\Housekeeping::run('demo', fn () => 5)); // another request is on it
        $held->release();

        $deadlock = new \Illuminate\Database\QueryException('mysql', 'update x', [], new \PDOException('SQLSTATE[40001]: Serialization failure: 1213 Deadlock found when trying to get lock'));
        $this->assertSame(0, \App\Support\Housekeeping::run('demo', fn () => throw $deadlock));
        $this->assertSame(7, \App\Support\Housekeeping::run('demo', fn () => 7)); // the lock was released

        $this->expectException(\RuntimeException::class);
        \App\Support\Housekeeping::run('demo', fn () => throw new \RuntimeException('a real bug still shows'));
    }

    // ---------- Output safety ----------

    public function test_the_top_bar_search_finds_what_each_role_can_open(): void
    {
        $tan = $this->user('tan.meiling');
        $this->as('aiman.rahman')->get('/search?q=badminton')->assertOk()
            ->assertSee(route('facilities.slot', 2), false)->assertSee(route('clubs.show', 1), false)->assertDontSee(route('facilities.edit', 2), false);
        $this->as('aiman.rahman')->get('/search?q=DK')->assertOk()->assertDontSee(route('facilities.slot', 12), false); // club-only room
        $this->as('aiman.rahman')->get('/search?q=Tan Mei')->assertOk()->assertDontSee(route('users.show', $tan), false);
        $this->as('siti.nurhaliza')->get('/search?q=badminton')->assertOk()->assertSee(route('facilities.edit', 2), false);
        $this->as('siti.nurhaliza')->get('/search?q=BR-00')->assertOk()->assertSee('BR-001');
        $this->as('rachel.ooi')->get('/search?q=Tan Mei')->assertOk()->assertSee(route('users.show', $tan), false);
        $this->as('rachel.ooi')->get('/search?q=photo')->assertOk()->assertSee(route('club-applications.index'), false); // pending club
        $this->as('lee.chonghao')->get('/search?q=badminton')->assertOk()->assertDontSee(route('facilities.slot', 2), false);
        $this->as('aiman.rahman')->get('/')->assertSee('action="'.route('search').'"', false);
    }

    public function test_search_treats_wildcards_and_markup_as_plain_text(): void
    {
        $this->as('rachel.ooi')->get('/search?q=%25%25')->assertOk()->assertSee('Nothing matches');
        $this->as('rachel.ooi')->get('/search?q=__')->assertOk()->assertSee('Nothing matches');
        $this->as('rachel.ooi')->get('/users?q=%25%25')->assertOk()->assertDontSee($this->user('tan.meiling')->email);
        $this->as('rachel.ooi')->get('/search?q='.urlencode('<b>x</b>'))->assertOk()->assertDontSee('<b>x</b>', false);
        $this->as('rachel.ooi')->get('/search?q=a')->assertOk()->assertSee('at least 2 characters');
    }

    public function test_error_pages_explain_and_lead_back(): void
    {
        $this->as('aiman.rahman')->get('/no-such-page')->assertNotFound()->assertSee('Page not found')->assertSee('Go to overview');
        $this->as('aiman.rahman')->get('/users')->assertForbidden()->assertSee('You cannot open this page')->assertSee('do not have access');
        $this->get('/no-such-page')->assertNotFound()->assertSee('Page not found'); // signed out too
    }

    public function test_an_expired_session_goes_back_to_the_form_with_what_was_typed(): void
    {
        \Illuminate\Support\Facades\Route::middleware('web')->post('/_expired', fn () => throw new \Illuminate\Session\TokenMismatchException());
        $this->as('aiman.rahman')->from('/profile')->post('/_expired', ['phone' => '012-345 6789', 'current_password' => 'secret'])
            ->assertRedirect('/profile')->assertSessionHasErrors('session')->assertSessionHasInput('phone', '012-345 6789');
        $this->assertNull(session('_old_input.current_password'));
        $this->as('aiman.rahman')->followingRedirects()->from('/profile')->post('/_expired', ['phone' => '1'])->assertSee('Your session timed out');
    }

    public function test_hostile_names_are_shown_as_text(): void
    {
        $evil = '<script>alert(1)</script>\'");x';
        Club::find(1)->update(['name' => $evil]);
        $member = \App\Models\ClubMembership::where('club_id', 1)->where('position', 'member')->where('status', 'approved')
            ->whereHas('student.user', fn ($q) => $q->where('status', 'active'))->value('student_id');
        foreach (['/clubs', '/clubs/1'] as $path) {
            $html = $this->as(\App\Models\User::find($member))->get($path)->assertOk()->getContent();
            $this->assertStringNotContainsString('<script>alert(1)</script>', $html, $path);
        }
        foreach (['/admin/clubs', '/admin/clubs/1', '/club-applications'] as $path) {
            $this->assertStringNotContainsString('<script>alert(1)</script>', $this->as('rachel.ooi')->get($path)->getContent(), $path);
        }
        $this->assertStringNotContainsString('<script>alert(1)</script>', $this->as('tan.meiling')->get('/committee/members')->getContent());
    }

    public function test_csv_cells_cannot_start_a_formula(): void
    {
        $this->assertSame("'=HYPERLINK(\"x\")", Csv::cell('=HYPERLINK("x")'));
        $this->assertSame("'+1+1", Csv::cell('+1+1'));
        $this->assertSame("'@SUM(A1)", Csv::cell('@SUM(A1)'));
        $this->assertSame('-5', Csv::cell('-5'));
        $this->assertSame('Badminton', Csv::cell('Badminton'));
        $this->assertSame('', Csv::cell(null));
        $u = $this->user('aiman.rahman');
        $u->update(['name' => '=cmd|"/c calc"!A1']);
        $this->assertStringContainsString("'=cmd", $this->as('rachel.ooi')->get('/users?format=csv')->streamedContent());
    }

    public function test_forms_need_the_csrf_token(): void
    {
        $this->withMiddleware();
        $u = $this->user('aiman.rahman');
        $res = $this->as($u)->call('POST', '/notifications/read-all', [], [], [], ['HTTP_X_REQUESTED_WITH' => '']);
        // Laravel skips CSRF when running unit tests; check the middleware is in the web group instead.
        $this->assertContains(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, app('router')->getMiddlewareGroups()['web']);
    }
}
