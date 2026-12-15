<?php

/*
 * Module 1: User and Role Management
 * Author: Ng Shao Kang (Member A)
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route guard by account role. Usage: ->middleware('role:staff,admin').
 * "committee" passes for a student holding a club position;
 * "advisor" passes for a staff member advising an approved club;
 * "facility" passes for Division of Facilities Management staff and admin.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user || $user->status !== 'active') {
            abort(403);
        }

        foreach ($roles as $role) {
            $allowed = match ($role) {
                'committee' => $user->isCommittee(),
                'advisor'   => $user->isAdvisor(),
                'facility'  => $user->isFacilityStaff(),
                default     => $user->role === $role,
            };
            if ($allowed) {
                return $next($request);
            }
        }

        abort(403, 'You do not have access to this page.');
    }
}
