{{--
    Module 1: User and Role Management
    Author: Ng Shao Kang (Member A)
    One user's details, status and roles.
--}}
@extends('layouts.app')
@section('title', $user->name)
@section('content')
    <x-page-head :title="$user->name" :crumbs="['Users and roles' => route('users.index'), $user->name => '#']"
        sub="{{ ucfirst($user->role) }}, {{ $user->student?->student_no ?? $user->staff?->staff_no }}. Every change here is logged with your name.">
        <x-slot:actions>
            <form method="post" action="{{ route('users.reset', $user) }}">@csrf<button class="btn" type="submit"><x-icon name="refresh" />Send password reset link</button></form>
        </x-slot:actions>
    </x-page-head>
    @foreach ($blockers as $b)<x-note tone="warn">Deactivate is blocked: {{ $b }}</x-note>@endforeach

    <form method="post" action="{{ route('users.update', $user) }}" class="row" novalidate>
        @csrf @method('put')
        <x-panel title="University record" :pad="true">
            <div class="grid2">
                <label class="fld"><span>Full name</span><input class="inp" name="name" value="{{ old('name', $user->name) }}" required></label>
                <label class="fld"><span>Email</span><input class="inp" type="email" name="email" value="{{ old('email', $user->email) }}" required></label>
                <label class="fld"><span>Phone</span><input class="inp" name="phone" value="{{ old('phone', $user->phone) }}"><small>The user can also change this.</small></label>
                @if ($user->student)
                    <label class="fld"><span>Student ID</span><input class="inp" name="student_no" value="{{ old('student_no', $user->student->student_no) }}"></label>
                    <label class="fld"><span>Programme</span><select class="inp" name="programme">@foreach ($programmes as $code => $label)<option value="{{ $code }}" @selected($user->student->programme === $code)>{{ $label }}</option>@endforeach</select></label>
                    <label class="fld"><span>Year</span><select class="inp" name="year_of_study">@foreach ([1, 2, 3, 4] as $y)<option value="{{ $y }}" @selected($user->student->year_of_study == $y)>Year {{ $y }}</option>@endforeach</select></label>
                @endif
                @if ($user->staff)
                    <label class="fld"><span>Staff ID</span><input class="inp" name="staff_no" value="{{ old('staff_no', $user->staff->staff_no) }}"></label>
                    <label class="fld"><span>Department</span><input class="inp" name="department" value="{{ old('department', $user->staff->department) }}"></label>
                    <label class="fld"><span>Position</span><input class="inp" name="position" value="{{ old('position', $user->staff->position) }}"></label>
                @endif
            </div>
        </x-panel>
        <x-panel title="Access" :pad="true" flex="1 1 320px" :maxw="420">
            <label class="fld"><span>Role</span><select class="inp" name="role">@foreach (['student', 'staff', 'admin'] as $r)<option value="{{ $r }}" @selected($user->role === $r)>{{ ucfirst($r) }}</option>@endforeach</select><small>Committee positions are set by the club, not here.</small></label>
            <label class="fld"><span>Account status</span><select class="inp" name="status">@foreach (['active', 'inactive'] as $s)<option value="{{ $s }}" @selected($user->status === $s)>{{ ucfirst($s) }}</option>@endforeach</select></label>
            <dl style="margin: 0; display: grid; grid-template-columns: auto 1fr; gap: 6px 14px; font-size: 13px"><dt class="muted">Signed up</dt><dd style="margin: 0">{{ $user->created_at->format('j M Y') }}</dd></dl>
            <div style="display: flex; justify-content: flex-end"><button class="btn btn-primary" type="submit">Save record</button></div>
        </x-panel>
    </form>

    @if ($user->student)
    <div class="row">
        <x-panel title="Clubs and positions" flex="1 1 380px">
            <table class="tbl"><thead><tr><th>Club</th><th>Position</th><th>Status</th></tr></thead><tbody>
            @forelse ($user->student->memberships as $m)
                <tr><td>{{ $m->club->name }}</td><td>{{ ucfirst($m->position) }}</td><td><x-status :value="$m->status" /></td></tr>
            @empty <tr><td colspan="3"><x-empty>Not in any club.</x-empty></td></tr> @endforelse
            </tbody></table>
        </x-panel>
        <x-panel title="Record" :pad="true" flex="1 1 300px">
            <dl style="margin: 0; display: grid; grid-template-columns: auto 1fr; gap: 8px 16px">
                <dt class="muted">Merit</dt><dd style="margin: 0">{{ $merit }} points</dd>
                <dt class="muted">No-shows, last 30 days</dt><dd style="margin: 0">{{ $noShows }} of {{ \App\Support\CampusSettings::rule('noshow_limit') }}</dd>
                <dt class="muted">Equipment out</dt><dd style="margin: 0">{{ $loans === null ? 'Service unavailable' : (count($loans) ? count($loans).' '.\Illuminate\Support\Str::plural('loan', count($loans)) : 'None') }}</dd>
                <dt class="muted">Bans</dt><dd style="margin: 0">{{ $user->restrictions->map(fn ($r) => str_replace('_', ' ', $r->type).' ('.$r->status.')')->join(', ') ?: 'None' }}</dd>
            </dl>
        </x-panel>
    </div>
    @endif
@endsection
