<?php

/*
 * Automated tests: who may open what (shared by all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 * Every page is opened as a guest, a student, a committee member, an advisor, Facilities staff and
 * Student Affairs. The expected answer for each is written out, so the table is the access policy.
 */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\EquipmentLoan;
use App\Models\Registration;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    /** Who each persona is in the seed. */
    private const PERSONAS = [
        'student'   => 'aiman.rahman',
        'committee' => 'tan.meiling',
        'advisor'   => 'lee.chonghao',
        'facility'  => 'siti.nurhaliza',
        'admin'     => 'rachel.ooi',
    ];

    /** Page => personas that get 200 (everyone else signed in gets 403; guests go to sign in). */
    public static function pages(): array
    {
        $all = ['student', 'committee', 'advisor', 'facility', 'admin'];
        $students = ['student', 'committee'];

        return [
            '/'                         => ['/', $all],
            '/calendar'                 => ['/calendar', $all],
            '/profile'                  => ['/profile', $all],
            '/notifications'            => ['/notifications', $all],
            '/faults/new'               => ['/faults/new', $all],
            '/clubs/1'                  => ['/clubs/1', $all],
            '/map'                      => ['/map', $students],
            '/bookings'                 => ['/bookings', $students],
            '/events'                   => ['/events', $students],
            '/events/4'                 => ['/events/4', $students],
            '/merit'                    => ['/merit', $students],
            '/borrow'                   => ['/borrow', $students],
            '/loans'                    => ['/loans', $students],
            '/clubs'                    => ['/clubs', $students],
            '/clubs/new'                => ['/clubs/new', $students],
            '/facilities/2/book'        => ['/facilities/2/book', $students],
            '/committee/members'        => ['/committee/members', ['committee']],
            '/committee/announcements' => ['/committee/announcements', ['committee']],
            '/committee/requests'       => ['/committee/requests', ['committee']],
            '/committee/positions'      => ['/committee/positions', ['committee']],
            '/committee/proposals'      => ['/committee/proposals', ['committee']],
            '/committee/proposals/new'  => ['/committee/proposals/new', ['committee']],
            '/committee/scanner'        => ['/committee/scanner', ['committee']],
            '/committee/proposals/4/attendees' => ['/committee/proposals/4/attendees', ['committee']],
            '/advisor/proposals'        => ['/advisor/proposals', ['advisor', 'admin']],
            '/admin/events'             => ['/admin/events', ['advisor', 'admin']],
            '/proposals/6/review'       => ['/proposals/6/review', ['advisor', 'admin']],
            '/facilities'               => ['/facilities', ['facility', 'admin']],
            '/facilities/new'           => ['/facilities/new', ['facility', 'admin']],
            '/facilities/2/edit'        => ['/facilities/2/edit', ['facility', 'admin']],
            '/faults'                   => ['/faults', ['facility', 'admin']],
            '/venue-requests'           => ['/venue-requests', ['facility', 'admin']],
            '/scanner'                  => ['/scanner', ['facility', 'admin']],
            '/equipment'                => ['/equipment', ['facility', 'admin']],
            '/counter'                  => ['/counter', ['facility', 'admin']],
            '/reports'                  => ['/reports', ['facility', 'admin']],
            '/users'                    => ['/users', ['admin']],
            '/users/create'             => ['/users/create', ['admin']],
            '/users/9'                  => ['/users/9', ['admin']],
            '/bans'                     => ['/bans', ['admin']],
            '/club-applications'        => ['/club-applications', ['admin']],
            '/admin/clubs'              => ['/admin/clubs', ['admin']],
            '/admin/clubs/1'            => ['/admin/clubs/1', ['admin']],
            '/settings'                 => ['/settings', ['admin']],
            '/services'                 => ['/services', ['admin']],
        ];
    }

    #[DataProvider('pages')]
    public function test_page_access(string $path, array $allowed): void
    {
        $this->get($path)->assertRedirect('/login');
        foreach (self::PERSONAS as $persona => $handle) {
            $this->flushSession();
            $status = $this->as($handle)->get($path)->getStatusCode();
            $expected = in_array($persona, $allowed, true) ? 200 : 403;
            $this->assertSame($expected, $status, "{$persona} ({$handle}) on {$path}");
        }
    }

    public function test_an_advisor_only_reviews_proposals_of_clubs_they_advise(): void
    {
        $other = \App\Models\Event::where('status', 'pending')->whereHas('club', fn ($q) => $q->where('advisor_id', '!=', $this->user('lee.chonghao')->id))->firstOrFail();
        $this->as('lee.chonghao')->get("/proposals/{$other->id}/review")->assertStatus(403);
        $this->as('lee.chonghao')->post("/proposals/{$other->id}/decide", ['decision' => 'approve'])->assertStatus(403);
        $this->assertSame('pending', $other->fresh()->status);
    }

    public function test_guests_are_sent_to_sign_in_for_every_action(): void
    {
        foreach (['/bookings/1/cancel', '/events/4/register', '/borrow', '/clubs/1/join', '/bans', '/users', '/notifications/read-all', '/committee/handover', '/services/check'] as $path) {
            $this->post($path)->assertRedirect('/login');
        }
        $this->put('/profile')->assertRedirect('/login');
        $this->put('/settings')->assertRedirect('/login');
    }

    public function test_signed_in_users_cannot_open_guest_pages(): void
    {
        foreach (['/login', '/register', '/forgot-password'] as $path) {
            $this->as('aiman.rahman')->get($path)->assertRedirect();
        }
    }

    public function test_students_only_see_their_own_bookings_tickets_and_loans(): void
    {
        $other = $this->user('wong.jiahui');
        $booking = Booking::where('student_id', $other->id)->where('booking_type', 'personal')->firstOrFail();
        $ticket = Registration::where('student_id', '!=', $this->user('aiman.rahman')->id)->firstOrFail();
        $this->as('aiman.rahman')->get("/bookings/{$booking->id}")->assertNotFound();
        $this->as('aiman.rahman')->post("/bookings/{$booking->id}/cancel")->assertNotFound();
        $this->as('aiman.rahman')->get("/tickets/{$ticket->id}")->assertNotFound();
        $this->as('aiman.rahman')->post("/tickets/{$ticket->id}/cancel")->assertNotFound();
        $loan = EquipmentLoan::where('student_id', '!=', $this->user('aiman.rahman')->id)->firstOrFail();
        $this->as('aiman.rahman')->post("/loans/{$loan->id}/cancel")->assertNotFound();
    }

    public function test_an_inactive_account_is_signed_out_on_its_next_request(): void
    {
        $u = $this->user('aiman.rahman');
        $this->as($u)->get('/')->assertOk();
        $u->update(['status' => 'inactive']);
        $this->get('/calendar')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_every_page_sends_the_security_headers(): void
    {
        $res = $this->as('aiman.rahman')->get('/');
        $res->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Referrer-Policy', 'same-origin');
        $this->assertStringContainsString("default-src 'self'", $res->headers->get('Content-Security-Policy'));
        $this->get('/login')->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_the_menu_only_lists_pages_the_user_can_open(): void
    {
        foreach (self::PERSONAS as $handle) {
            $user = $this->user($handle);
            foreach (\App\Support\NavMenu::for($user) as $item) {
                if (! isset($item['href'])) {
                    continue;
                }
                $this->flushSession();
                $path = parse_url($item['href'], PHP_URL_PATH) ?: '/';
                $this->assertSame(200, $this->as($user)->get($path)->getStatusCode(), "{$handle} menu item {$item['label']} ({$path})");
            }
        }
    }
}
