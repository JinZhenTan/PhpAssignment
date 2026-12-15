<?php

/*
 * Modules 1 and 2: User and Role Management, Club Management
 * Author: Ng Shao Kang (Member A)
 * Web services exposed to teammates (IFA format):
 *   getUserInfo, checkUserRestriction, createRestriction, getClubMembers
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Club;
use App\Models\Restriction;
use App\Models\User;
use App\Support\ApiResponse;
use App\Support\CampusSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class UserServiceController extends Controller
{
    /** GET /api/v1/users/{userId} */
    public function getUserInfo(int $userId): JsonResponse
    {
        $user = User::with(['student', 'staff'])->find($userId);
        if (! $user) {
            return ApiResponse::fail('User not found');
        }

        return ApiResponse::success(['user' => [
            'userId'     => $user->id,
            'name'       => $user->name,
            'email'      => $user->email,
            'role'       => $user->role,
            'status'     => $user->status,
            'studentNo'  => $user->student?->student_no,
            'programme'  => $user->student?->programme,
            'department' => $user->staff?->department,
        ]]);
    }

    /** GET /api/v1/users/{userId}/restrictions?type=booking_ban|borrowing_ban */
    public function checkUserRestriction(Request $request, int $userId): JsonResponse
    {
        $type = $request->query('type');
        if (! in_array($type, ['booking_ban', 'borrowing_ban'], true)) {
            return ApiResponse::error('type must be booking_ban or borrowing_ban', 422);
        }
        if (! User::whereKey($userId)->exists()) {
            return ApiResponse::fail('User not found');
        }

        $ban = Restriction::current()->where('user_id', $userId)->where('type', $type)->latest('start_date')->first();

        return ApiResponse::success([
            'restricted' => (bool) $ban,
            'reason'     => $ban?->reason,
            'endDate'    => $ban?->end_date?->toDateString(),
        ]);
    }

    /** POST /api/v1/restrictions: other modules create bans through this service only. */
    public function createRestriction(Request $request): JsonResponse
    {
        $v = Validator::make($request->all(), [
            'userId' => ['required', 'integer', 'exists:students,user_id'],
            'type'   => ['required', 'in:booking_ban,borrowing_ban'],
            'reason' => ['required', 'string', 'max:255'],
            'days'   => ['nullable', 'integer', 'between:1,365'],
        ]);
        if ($v->fails()) {
            return ApiResponse::error($v->errors()->first(), 422);
        }
        $d = $v->validated();

        if (Restriction::current()->where('user_id', $d['userId'])->where('type', $d['type'])->exists()) {
            return ApiResponse::fail('User already has an active '.str_replace('_', ' ', $d['type']));
        }

        $days = $d['days'] ?? CampusSettings::rule($d['type'] === 'booking_ban' ? 'booking_ban_days' : 'borrowing_ban_days');
        $ban = Restriction::create([
            'user_id'    => $d['userId'],
            'type'       => $d['type'],
            'reason'     => $d['reason'],
            'start_date' => now()->toDateString(),
            'end_date'   => now()->addDays($days)->toDateString(),
            'status'     => 'active',
        ]);
        $ban->tellStudent();

        return ApiResponse::success(['restrictionId' => $ban->id, 'endDate' => $ban->end_date->toDateString()]);
    }

    /** GET /api/v1/clubs/{clubId}/members */
    public function getClubMembers(int $clubId): JsonResponse
    {
        $club = Club::find($clubId);
        if (! $club) {
            return ApiResponse::fail('Club not found');
        }

        $members = $club->members()->with('student.user')->get()->map(fn ($m) => [
            'studentId' => $m->student_id,
            'name'      => $m->student->user->name,
            'position'  => $m->position,
        ]);

        return ApiResponse::success([
            'clubId'     => $club->id,
            'clubName'   => $club->name,
            'clubStatus' => $club->status,
            'members'    => $members->values()->all(),
        ]);
    }
}
