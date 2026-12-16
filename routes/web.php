<?php

/*
 * Web routes (shared by all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 * Every module's pages, each guarded by the roles that may use it.
 */

use App\Http\Controllers\Admin\ServiceMonitorController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\Clubs\ClubAdminController;
use App\Http\Controllers\Clubs\ClubController;
use App\Http\Controllers\Clubs\AnnouncementController;
use App\Http\Controllers\Clubs\CommitteeController;
use App\Http\Controllers\Equipment\CounterController;
use App\Http\Controllers\Equipment\InventoryController;
use App\Http\Controllers\Equipment\LoanController;
use App\Http\Controllers\Events\EventController;
use App\Http\Controllers\Events\ProposalController;
use App\Http\Controllers\Facilities\BookingController;
use App\Http\Controllers\Facilities\FacilityAdminController;
use App\Http\Controllers\Facilities\FaultController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\Users\ProfileController;
use App\Http\Controllers\Users\RestrictionController;
use App\Http\Controllers\Users\UserAdminController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar');
    Route::get('/search', SearchController::class)->middleware('throttle:60,1')->name('search');
    Route::get('/clubs/{club}', [ClubController::class, 'show'])->whereNumber('club')->name('clubs.show');
    Route::get('/reports', [ReportController::class, 'index'])->middleware('role:admin,facility')->name('reports.index');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifications/{id}', [NotificationController::class, 'open'])->whereUuid('id')->name('notifications.open');

    // Member A, Module 1: users and bans (Student Affairs admin)
    Route::middleware('role:admin')->group(function () {
        Route::get('/users', [UserAdminController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserAdminController::class, 'create'])->name('users.create');
        Route::post('/users', [UserAdminController::class, 'store'])->name('users.store');
        Route::get('/users/{user}', [UserAdminController::class, 'show'])->name('users.show');
        Route::put('/users/{user}', [UserAdminController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/reset', [UserAdminController::class, 'sendReset'])->name('users.reset');
        Route::get('/bans', [RestrictionController::class, 'index'])->name('restrictions.index');
        Route::post('/bans', [RestrictionController::class, 'store'])->name('restrictions.store');
        Route::post('/bans/{restriction}/lift', [RestrictionController::class, 'lift'])->name('restrictions.lift');
        Route::get('/services', [ServiceMonitorController::class, 'index'])->name('services.index');
        Route::post('/services/check', [ServiceMonitorController::class, 'check'])->middleware('throttle:6,1')->name('services.check');
        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    });

    // Member A, Module 2: clubs
    Route::middleware('role:student')->group(function () {
        Route::get('/clubs', [ClubController::class, 'mine'])->name('clubs.mine');
        Route::get('/clubs/new', [ClubController::class, 'create'])->name('clubs.create');
        Route::post('/clubs', [ClubController::class, 'store'])->name('clubs.store');
        Route::post('/clubs/{club}/join', [ClubController::class, 'join'])->name('clubs.join');
        Route::post('/clubs/{club}/withdraw', [ClubController::class, 'withdraw'])->name('clubs.withdraw');
        Route::post('/clubs/{club}/leave', [ClubController::class, 'leave'])->name('clubs.leave');
    });
    Route::middleware('role:committee')->prefix('committee')->group(function () {
        Route::get('/members', [CommitteeController::class, 'members'])->name('committee.members');
        Route::get('/requests', [CommitteeController::class, 'requests'])->name('committee.requests');
        Route::post('/requests/{membership}', [CommitteeController::class, 'decide'])->name('committee.decide');
        Route::get('/positions', [CommitteeController::class, 'positions'])->name('committee.positions');
        Route::post('/positions/{membership}', [CommitteeController::class, 'changePosition'])->name('committee.position');
        Route::post('/handover', [CommitteeController::class, 'handover'])->name('committee.handover');
        Route::post('/members/{membership}/remove', [CommitteeController::class, 'remove'])->name('committee.remove');
        Route::get('/announcements', [AnnouncementController::class, 'index'])->name('committee.announcements');
        Route::post('/announcements', [AnnouncementController::class, 'store'])->middleware('throttle:20,1')->name('committee.announcements.store');
        Route::post('/announcements/{announcement}/delete', [AnnouncementController::class, 'destroy'])->name('committee.announcements.destroy');
        Route::post('/logo', [AnnouncementController::class, 'logo'])->name('committee.logo');
    });
    Route::middleware('role:admin')->group(function () {
        Route::get('/club-applications', [ClubAdminController::class, 'applications'])->name('club-applications.index');
        Route::post('/club-applications/{club}', [ClubAdminController::class, 'decide'])->name('club-applications.decide');
        Route::get('/admin/clubs', [ClubAdminController::class, 'index'])->name('admin.clubs.index');
        Route::get('/admin/clubs/{club}', [ClubAdminController::class, 'edit'])->name('admin.clubs.edit');
        Route::put('/admin/clubs/{club}', [ClubAdminController::class, 'update'])->name('admin.clubs.update');
        Route::post('/admin/clubs/{club}/appoint', [ClubAdminController::class, 'appoint'])->name('admin.clubs.appoint');
    });

    // Member B, Modules 3 and 4: facilities, faults, bookings
    Route::get('/faults/new', [FaultController::class, 'create'])->name('faults.create');
    Route::post('/faults', [FaultController::class, 'store'])->name('faults.store');
    Route::post('/faults/{fault}/me-too', [FaultController::class, 'support'])->middleware('throttle:30,1')->name('faults.support');
    Route::middleware('role:student')->group(function () {
        Route::get('/map', [BookingController::class, 'map'])->name('facilities.map');
        Route::get('/facilities/{facility}/book', [BookingController::class, 'slot'])->name('facilities.slot');
        Route::post('/facilities/{facility}/book', [BookingController::class, 'store'])->middleware('throttle:20,1')->name('facilities.book');
        Route::post('/facilities/{facility}/watch', [BookingController::class, 'watch'])->middleware('throttle:20,1')->name('facilities.watch');
        Route::post('/watches/{watch}/delete', [BookingController::class, 'unwatch'])->name('bookings.unwatch');
        Route::get('/bookings', [BookingController::class, 'mine'])->name('bookings.mine');
        Route::get('/bookings/{booking}', [BookingController::class, 'pass'])->name('bookings.pass');
        Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    });
    Route::middleware('role:facility')->group(function () {
        Route::get('/facilities', [FacilityAdminController::class, 'index'])->name('facilities.index');
        Route::get('/facilities/new', [FacilityAdminController::class, 'create'])->name('facilities.create');
        Route::post('/facilities', [FacilityAdminController::class, 'store'])->name('facilities.store');
        Route::get('/facilities/{facility}/edit', [FacilityAdminController::class, 'edit'])->name('facilities.edit');
        Route::put('/facilities/{facility}', [FacilityAdminController::class, 'update'])->name('facilities.update');
        Route::post('/facilities/{facility}/closures', [FacilityAdminController::class, 'storeClosure'])->name('facilities.closures.store');
        Route::post('/facilities/{facility}/closures/{closure}/delete', [FacilityAdminController::class, 'destroyClosure'])->name('facilities.closures.destroy');
        Route::get('/faults', [FaultController::class, 'index'])->name('faults.index');
        Route::post('/faults/{fault}/start', [FaultController::class, 'startRepair'])->name('faults.start');
        Route::post('/faults/{fault}/close', [FaultController::class, 'closeFacility'])->name('faults.close');
        Route::post('/faults/{fault}/resolve', [FaultController::class, 'resolve'])->name('faults.resolve');
        Route::get('/venue-requests', [FacilityAdminController::class, 'venueRequests'])->name('venue-requests.index');
        Route::post('/venue-requests/{booking}', [FacilityAdminController::class, 'decideVenue'])->name('venue-requests.decide');
        Route::get('/scanner', [FacilityAdminController::class, 'scanner'])->name('bookings.scanner');
        Route::post('/scanner/{booking}', [FacilityAdminController::class, 'checkIn'])->name('bookings.checkin');
    });

    // Member C, Modules 5 and 6: events, registration, attendance, merit
    Route::middleware('role:student')->group(function () {
        Route::get('/events', [EventController::class, 'index'])->name('events.index');
        Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
        Route::post('/events/{event}/register', [EventController::class, 'register'])->name('events.register');
        Route::get('/tickets/{registration}', [EventController::class, 'ticket'])->name('events.ticket');
        Route::post('/tickets/{registration}/cancel', [EventController::class, 'cancel'])->name('events.cancel');
        Route::get('/merit', [EventController::class, 'merit'])->name('merit.mine');
    });
    Route::middleware('role:committee')->prefix('committee')->group(function () {
        Route::get('/proposals', [ProposalController::class, 'index'])->name('proposals.index');
        Route::get('/proposals/new', [ProposalController::class, 'create'])->name('proposals.create');
        Route::post('/proposals', [ProposalController::class, 'store'])->name('proposals.store');
        Route::get('/proposals/{event}/edit', [ProposalController::class, 'edit'])->name('proposals.edit');
        Route::put('/proposals/{event}', [ProposalController::class, 'update'])->name('proposals.update');
        Route::delete('/proposals/{event}', [ProposalController::class, 'destroy'])->name('proposals.destroy');
        Route::get('/proposals/{event}/attendees', [ProposalController::class, 'attendees'])->name('proposals.attendees');
        Route::post('/proposals/{event}/cancel', [ProposalController::class, 'cancel'])->name('proposals.cancel');
        Route::get('/scanner', [ProposalController::class, 'scanner'])->name('attendance.scanner');
        Route::post('/scanner/{registration}', [ProposalController::class, 'markAttended'])->name('attendance.mark');
    });
    Route::middleware('role:advisor,admin')->group(function () {
        Route::get('/advisor/proposals', [ProposalController::class, 'reviewList'])->name('advisor.proposals');
        Route::get('/admin/events', [ProposalController::class, 'reviewList'])->name('admin.events.index');
        Route::get('/proposals/{event}/review', [ProposalController::class, 'review'])->name('proposals.review');
        Route::post('/proposals/{event}/decide', [ProposalController::class, 'decide'])->name('proposals.decide');
    });

    // Member D, Modules 7 and 8: equipment inventory, loans
    Route::middleware('role:student')->group(function () {
        Route::get('/borrow', [LoanController::class, 'create'])->name('loans.create');
        Route::post('/borrow', [LoanController::class, 'store'])->middleware('throttle:20,1')->name('loans.store');
        Route::get('/loans', [LoanController::class, 'mine'])->name('loans.mine');
        Route::post('/loans/{loan}/cancel', [LoanController::class, 'cancel'])->name('loans.cancel');
    });
    Route::middleware('role:facility')->group(function () {
        Route::get('/equipment', [InventoryController::class, 'index'])->name('equipment.index');
        Route::post('/equipment/types', [InventoryController::class, 'storeType'])->name('equipment.types.store');
        Route::post('/equipment/{equipment}/items', [InventoryController::class, 'addItems'])->name('equipment.items.store');
        Route::put('/equipment/items/{item}', [InventoryController::class, 'updateItem'])->name('equipment.items.update');
        Route::post('/equipment/{equipment}/restock', [InventoryController::class, 'restock'])->name('equipment.restock');
        Route::post('/equipment/{equipment}/image', [InventoryController::class, 'typeImage'])->name('equipment.types.image');
        Route::get('/counter', [CounterController::class, 'index'])->name('loans.counter');
        Route::post('/counter/{loan}/collect', [CounterController::class, 'collect'])->name('loans.collect');
        Route::post('/counter/lines/{line}/return', [CounterController::class, 'receive'])->name('loans.receive');
    });
});
