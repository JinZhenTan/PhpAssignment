<?php

/*
 * Module 1: User and Role Management
 * Author: Ng Shao Kang (Member A)
 * My profile: users change only their phone and password. Name, IDs and
 * programme come from the university record and are edited by admin only.
 * Secure coding: passwords hashed with bcrypt (Hash::make), current password required.
 */

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Support\ServiceClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->load(['student', 'staff']);
        $memberships = $user->student?->memberships()->with('club')->where('status', 'approved')->get() ?? collect();

        return view('users.profile', [
            'user'        => $user,
            'memberships' => $memberships,
            // Member C's getMeritSummary web service
            'merit'       => $user->student ? (ServiceClient::ok($m = ServiceClient::get("students/{$user->id}/merit")) ? $m['totalPoints'] : 'unavailable') : null,
            'bans'        => $user->restrictions()->current()->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'phone'            => ['nullable', 'regex:/^[0-9+\-\s]{9,20}$/'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password'         => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
        ], ['phone.regex' => 'Use digits, spaces or dashes, e.g. 012-345 6789.']);

        $user->phone = $data['phone'] ?? null;
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();

        return back()->with('status', 'Your profile is saved.');
    }
}
