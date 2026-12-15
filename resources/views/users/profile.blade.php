{{--
    Module 1: User and Role Management
    Author: Ng Shao Kang (Member A)
    The signed-in user's profile and password.
--}}
@extends('layouts.app')
@section('title', 'My profile')
@section('inline-errors', 'current_password,password,phone')
@section('content')
    <div class="page-head">
        <div>
            <h1>My profile</h1>
            <p>Name, ID and programme come from the university record. Ask Student Affairs to correct them.</p>
        </div>
    </div>

    <div class="row">
        <section class="panel" style="flex: 1 1 360px; max-width: 480px; min-width: 0">
            <div class="panel-head"><h2>University record</h2></div>
            <div class="panel-body">
                <div style="display: flex; gap: 14px; align-items: center">
                    <span class="avatar" style="width: 64px; height: 64px; font-size: 22px">{{ $user->initials() }}</span>
                    <span><b style="font-size: 17px; font-weight: 600">{{ $user->name }}</b><br>
                        <span class="muted">{{ ucfirst($user->role) }}, active since {{ $user->created_at->format('M Y') }}</span></span>
                </div>
                <dl style="margin: 0; display: grid; grid-template-columns: auto 1fr; gap: 8px 16px">
                    @if ($user->student)
                        <dt class="muted">Student ID</dt><dd style="margin: 0">{{ $user->student->student_no }}</dd>
                        <dt class="muted">Programme</dt><dd style="margin: 0">{{ $user->student->programme }}, Year {{ $user->student->year_of_study }}</dd>
                    @endif
                    @if ($user->staff)
                        <dt class="muted">Staff ID</dt><dd style="margin: 0">{{ $user->staff->staff_no }}</dd>
                        <dt class="muted">Department</dt><dd style="margin: 0">{{ $user->staff->department }}</dd>
                    @endif
                    <dt class="muted">Email</dt><dd style="margin: 0">{{ $user->email }}</dd>
                    <dt class="muted">Campus</dt><dd style="margin: 0">Penang Branch</dd>
                </dl>
                <span class="muted" style="font-size: 13px">Locked. Only Student Affairs can change these.</span>
            </div>
        </section>

        <section class="panel" style="flex: 999 1 420px; min-width: 0">
            <div class="panel-head"><h2>Your details</h2></div>
            <form method="post" action="{{ route('profile.update') }}" class="panel-body" novalidate>
                @csrf
                @method('put')
                <label class="fld" style="max-width: 320px"><span>Phone number</span>
                    <input class="inp @error('phone') is-invalid @enderror" name="phone" value="{{ old('phone', $user->phone) }}">
                    @error('phone')<span class="err">{{ $message }}</span>@else<small>Used by the counter if you are late returning equipment.</small>@enderror
                </label>
                <div style="border-top: 1px solid #EAEEF2; padding-top: 14px; display: flex; flex-direction: column; gap: 14px">
                    <b style="font-weight: 600">Change password</b>
                    <div class="grid2">
                        <label class="fld"><span>Current password</span>
                            <input class="inp @error('current_password') is-invalid @enderror" type="password" name="current_password" autocomplete="current-password">
                            @error('current_password')<span class="err">{{ $message }}</span>@enderror
                        </label>
                        <label class="fld"><span>New password</span>
                            <input class="inp @error('password') is-invalid @enderror" type="password" name="password" placeholder="At least 8 characters" autocomplete="new-password">
                            @error('password')<span class="err">{{ $message }}</span>@enderror
                        </label>
                        <label class="fld"><span>Confirm new password</span>
                            <input class="inp" type="password" name="password_confirmation" autocomplete="new-password">
                        </label>
                    </div>
                </div>
                <div style="display: flex; justify-content: flex-end"><button class="btn btn-primary" type="submit">Save changes</button></div>
            </form>
        </section>
    </div>

    @if ($user->student)
        <section class="panel">
            <div class="panel-head"><h2>At a glance</h2></div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr))">
                <div style="padding: 14px 16px"><span class="muted" style="font-size: 13px">Clubs</span><br>
                    <b style="font-weight: 600">{{ $memberships->map(fn ($m) => $m->club->name.', '.$m->position)->join('; ') ?: 'None' }}</b></div>
                <div style="padding: 14px 16px; border-left: 1px solid #EAEEF2"><span class="muted" style="font-size: 13px">Merit</span><br>
                    <b style="font-weight: 600">{{ $merit }}{{ is_numeric($merit) ? " points" : "" }}</b></div>
                <div style="padding: 14px 16px; border-left: 1px solid #EAEEF2"><span class="muted" style="font-size: 13px">Bans</span><br>
                    <b style="font-weight: 600">{{ $bans->map(fn ($b) => str_replace('_', ' ', $b->type).' until '.$b->end_date?->format('j M'))->join(', ') ?: 'None' }}</b></div>
            </div>
        </section>
    @endif
@endsection
