<?php

/*
 * Web services between modules, prefix /api/v1 (IFA format, X-API-KEY required).
 * Each member adds their provider routes in their own group below.
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 */

use App\Http\Controllers\Api\BookingServiceController;
use App\Http\Controllers\Api\EventServiceController;
use App\Http\Controllers\Api\LoanServiceController;
use App\Http\Controllers\Api\UserServiceController;
use App\Support\ApiResponse;
use Illuminate\Support\Facades\Route;

Route::middleware('api.key')->group(function () {

    // Health check used to prove the IFA envelope works end to end.
    Route::get('/ping', fn () => ApiResponse::success(['service' => 'Campus Hub']));

    // Member A: Ng Shao Kang (users, restrictions, clubs)
    Route::get('/users/{userId}', [UserServiceController::class, 'getUserInfo'])->whereNumber('userId');
    Route::get('/users/{userId}/restrictions', [UserServiceController::class, 'checkUserRestriction'])->whereNumber('userId');
    Route::post('/restrictions', [UserServiceController::class, 'createRestriction']);
    Route::get('/clubs/{clubId}/members', [UserServiceController::class, 'getClubMembers'])->whereNumber('clubId');

    // Member B: Tan Jin Zhen (facilities, bookings)
    Route::get('/facilities/{facilityId}/availability', [BookingServiceController::class, 'checkAvailability'])->whereNumber('facilityId');
    Route::post('/bookings', [BookingServiceController::class, 'createBooking']);
    Route::get('/bookings/{bookingId}', [BookingServiceController::class, 'getBookingDetails'])->whereNumber('bookingId');

    // Member C: Tang Jun Ping (events, merit)
    Route::get('/events/{eventId}', [EventServiceController::class, 'getEventDetails'])->whereNumber('eventId');
    Route::get('/students/{userId}/merit', [EventServiceController::class, 'getMeritSummary'])->whereNumber('userId');

    // Member D: Ng Wei Hong (equipment, loans)
    Route::get('/equipment/availability', [LoanServiceController::class, 'getEquipmentAvailability']);
    Route::get('/students/{userId}/loans', [LoanServiceController::class, 'getActiveLoans'])->whereNumber('userId');
});
