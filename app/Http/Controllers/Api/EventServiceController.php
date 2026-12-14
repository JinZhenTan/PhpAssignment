<?php

/*
 * Modules 5 and 6: Event Proposal, Registration, Attendance and Merit
 * Author: Tang Jun Ping (Member C)
 * Web services exposed to teammates (IFA format): getEventDetails, getMeritSummary
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\MeritRecord;
use App\Models\Student;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class EventServiceController extends Controller
{
    /** GET /api/v1/events/{eventId} */
    public function getEventDetails(int $eventId): JsonResponse
    {
        $e = Event::with('club')->withCount(['registrations as registered' => fn ($q) => $q->where('status', 'registered')])->find($eventId);
        if (! $e) {
            return ApiResponse::fail('Event not found');
        }

        return ApiResponse::success([
            'eventId' => $e->id, 'title' => $e->title, 'clubId' => $e->club_id, 'clubName' => $e->club->name,
            'startDateTime' => $e->start_datetime->format('Y-m-d H:i:s'), 'endDateTime' => $e->end_datetime->format('Y-m-d H:i:s'),
            'quota' => $e->quota, 'registered' => $e->registered, 'eventStatus' => $e->status, 'venueBookingId' => $e->venue_booking_id,
        ]);
    }

    /** GET /api/v1/students/{userId}/merit */
    public function getMeritSummary(int $userId): JsonResponse
    {
        if (! Student::whereKey($userId)->exists()) {
            return ApiResponse::fail('Student not found');
        }
        $records = MeritRecord::with('attendance.registration.event')->where('student_id', $userId)->latest('awarded_at')->get();

        return ApiResponse::success([
            'totalPoints' => (int) $records->sum('points'),
            'records' => $records->map(fn ($r) => [
                'eventTitle' => $r->attendance->registration->event->title, 'points' => $r->points, 'awardedAt' => $r->awarded_at->format('Y-m-d H:i:s'),
            ])->values()->all(),
        ]);
    }
}
