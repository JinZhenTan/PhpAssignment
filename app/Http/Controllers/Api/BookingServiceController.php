<?php

/*
 * Modules 3 and 4: Facility Management, Facility Booking
 * Author: Tan Jin Zhen (Member B)
 * Web services exposed to teammates (IFA format):
 *   checkAvailability, createBooking (club venue request), getBookingDetails
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Facility;
use App\Services\BookingService;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class BookingServiceController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    /** GET /api/v1/facilities/{facilityId}/availability?startDateTime=&endDateTime= */
    public function checkAvailability(Request $request, int $facilityId): JsonResponse
    {
        $v = Validator::make($request->query(), [
            'startDateTime' => ['required', 'date'],
            'endDateTime'   => ['required', 'date', 'after:startDateTime'],
        ]);
        if ($v->fails()) {
            return ApiResponse::error($v->errors()->first(), 422);
        }
        $facility = Facility::find($facilityId);
        if (! $facility) {
            return ApiResponse::fail('Facility not found');
        }

        $start = Carbon::parse($request->query('startDateTime'));
        $end = Carbon::parse($request->query('endDateTime'));
        $clashes = $this->bookings->clashes($facility, $start, $end);
        $closures = $this->bookings->closures($facility, $start, $end);

        return ApiResponse::success([
            'available'      => $facility->isOpen() && $clashes->isEmpty() && $closures->isEmpty(),
            'facilityStatus' => $facility->status,
            // Planned maintenance windows in the requested time (Member B).
            'maintenance'    => $closures->map(fn ($c) => [
                'start' => $c->starts_at->format('Y-m-d H:i:s'), 'end' => $c->ends_at->format('Y-m-d H:i:s'), 'reason' => $c->reason,
            ])->values()->all(),
            'clashes'        => $clashes->map(fn ($b) => [
                'start' => $b->start_datetime->format('Y-m-d H:i:s'), 'end' => $b->end_datetime->format('Y-m-d H:i:s'),
                'facility' => $b->facility->name, 'bookingType' => $b->booking_type,
            ])->values()->all(),
        ]);
    }

    /** POST /api/v1/bookings: a club venue request from an event proposal; it waits as pending. */
    public function createBooking(Request $request): JsonResponse
    {
        $v = Validator::make($request->all(), [
            'facilityId'    => ['required', 'integer'],
            'bookingType'   => ['required', 'in:club'],
            'eventId'       => ['required', 'integer', 'exists:events,id'],
            'studentId'     => ['nullable', 'integer', 'exists:students,user_id'],
            'startDateTime' => ['required', 'date', 'after:now'],
            'endDateTime'   => ['required', 'date', 'after:startDateTime'],
        ]);
        if ($v->fails()) {
            return ApiResponse::error($v->errors()->first(), 422);
        }
        $d = $v->validated();
        $facility = Facility::find($d['facilityId']);
        if (! $facility) {
            return ApiResponse::fail('Facility not found');
        }
        if (! in_array($facility->bookable_by, ['club', 'both'], true) || ! $facility->isOpen()) {
            return ApiResponse::fail("{$facility->name} cannot be booked by clubs right now");
        }
        $start = Carbon::parse($d['startDateTime']);
        $end = Carbon::parse($d['endDateTime']);
        $open = $start->copy()->setTimeFromTimeString($facility->open_time);
        $close = $start->copy()->setTimeFromTimeString($facility->close_time);
        if ($start->lt($open) || $end->gt($close) || ! $start->isSameDay($end)) {
            return ApiResponse::fail("{$facility->name} is open ".substr($facility->open_time, 0, 5).' to '.substr($facility->close_time, 0, 5).' on one day');
        }

        $booking = DB::transaction(function () use ($facility, $start, $end, $d) {
            Facility::whereIn('id', $facility->linkedIds())->lockForUpdate()->get();
            if (Booking::whereIn('facility_id', $facility->linkedIds())->where('booking_type', 'club')
                ->whereIn('status', Booking::HOLDS_SLOT)->where('start_datetime', '<', $end)->where('end_datetime', '>', $start)->exists()) {
                return null; // another club already holds or requested it
            }

            return Booking::create([
                'facility_id' => $facility->id, 'student_id' => $d['studentId'] ?? null, 'event_id' => $d['eventId'],
                'booking_type' => 'club', 'start_datetime' => $start, 'end_datetime' => $end, 'status' => 'pending',
            ]);
        });
        if (! $booking) {
            return ApiResponse::fail('Another club already requested this venue at that time');
        }

        return ApiResponse::success([
            'bookingId' => $booking->id, 'bookingStatus' => $booking->status,
            'studentClashes' => $this->bookings->clashes($facility, $start, $end, $booking->id)->count(),
        ]);
    }

    /** GET /api/v1/bookings/{bookingId} */
    public function getBookingDetails(int $bookingId): JsonResponse
    {
        $b = Booking::with('facility')->find($bookingId);
        if (! $b) {
            return ApiResponse::fail('Booking not found');
        }

        return ApiResponse::success([
            'bookingId'     => $b->id,
            'facility'      => ['id' => $b->facility->id, 'name' => $b->facility->name, 'type' => $b->facility->type, 'venue' => $b->facility->venueName()],
            'studentId'     => $b->student_id,
            'eventId'       => $b->event_id,
            'bookingType'   => $b->booking_type,
            'startDateTime' => $b->start_datetime->format('Y-m-d H:i:s'),
            'endDateTime'   => $b->end_datetime->format('Y-m-d H:i:s'),
            'bookingStatus' => $b->status,
        ]);
    }
}
