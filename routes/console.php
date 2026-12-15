<?php

/*
 * Artisan commands and schedule (shared by all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 * Clean-up jobs: booking no-shows (B), finished events (C), overdue loans (D).
 */

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Member B: release unchecked bookings as no-shows (and ban repeat offenders) every minute.
// On XAMPP run `php artisan schedule:work`, or `php artisan bookings:sweep` once.
Artisan::command('bookings:sweep', function (App\Services\BookingService $bookings) {
    $this->info($bookings->sweepNoShows().' booking(s) marked as no-shows.');
})->purpose('Mark confirmed bookings past their check-in window as no-shows');
Illuminate\Support\Facades\Schedule::command('bookings:sweep')->everyMinute();

// Member C: approved events that have ended become completed.
Illuminate\Support\Facades\Schedule::call(fn () => app(App\Services\EventService::class)->completeFinished())->everyFiveMinutes();

// Member D: collected loans past their due time become overdue.
Illuminate\Support\Facades\Schedule::call(fn () => app(App\Services\LoanService::class)->sweepOverdue())->everyFiveMinutes();
