{{--
    Module 1: User and Role Management
    Author: Ng Shao Kang (Member A)
    Users and roles list.
--}}
@extends('layouts.app')
@section('title', 'Users and roles')
@section('content')
    <x-page-head title="Users and roles" sub="Names and IDs come from university records. Deactivating is blocked while a user is president or has equipment out.">
        <x-slot:actions><a class="btn" href="{{ route('users.index', request()->only('q', 'role', 'status') + ['format' => 'csv']) }}"><x-icon name="download" />Export CSV</a><a class="btn btn-primary" href="{{ route('users.create') }}"><x-icon name="plus" />Add staff account</a></x-slot:actions>
    </x-page-head>
    <x-panel>
        <x-slot:toolbar>
            <form method="get" style="display: contents">
                <label class="search" style="background: #FFFFFF; max-width: 320px"><x-icon name="search" /><input type="search" name="q" value="{{ request('q') }}" placeholder="Find by name, email or ID" aria-label="Find by name, email or ID"></label>
                <select class="inp" name="role" style="width: auto" aria-label="Role" onchange="this.form.submit()">
                    <option value="">All roles</option>@foreach (['student', 'staff', 'admin'] as $r)<option value="{{ $r }}" @selected(request('role') === $r)>{{ ucfirst($r) }}</option>@endforeach
                </select>
                <select class="inp" name="status" style="width: auto" aria-label="Status" onchange="this.form.submit()">
                    <option value="">All statuses</option>@foreach (['active', 'inactive'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach
                </select>
                <span class="muted" style="margin-left: auto; font-size: 13px">{{ $users->total() }} users</span>
            </form>
        </x-slot:toolbar>
        <div style="overflow-x: auto">
            <table class="tbl" style="min-width: 820px">
                <thead><tr><th>Name</th><th>ID</th><th>Role</th><th>Department or programme</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                @forelse ($users as $u)
                    <tr>
                        <td><b style="font-weight: 600">{{ $u->name }}</b><br><span class="muted" style="font-size: 13px">{{ $u->email }}</span></td>
                        <td class="muted">{{ $u->student?->student_no ?? $u->staff?->staff_no }}</td>
                        <td>{{ ucfirst($u->role) }}</td>
                        <td>{{ $u->student ? $u->student->programme.', Year '.$u->student->year_of_study : $u->staff?->department }}</td>
                        <td><x-status :value="$u->status" /></td>
                        <td style="text-align: right"><a class="btn btn-sm" href="{{ route('users.show', $u) }}">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty>No users match these filters.</x-empty></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <x-slot:foot>{{ $users->links('partials.pager') }}</x-slot:foot>
    </x-panel>
@endsection
