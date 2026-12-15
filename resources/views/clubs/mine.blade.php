{{--
    Module 2: Club Management
    Author: Ng Shao Kang (Member A)
    The clubs a student belongs to or has asked to join.
--}}
@extends('layouts.app')
@section('title', 'My clubs')
@section('content')
    <x-page-head title="My clubs" sub="Clubs you belong to, and clubs open for new members.">
        <x-slot:actions><a class="btn btn-primary" href="{{ route('clubs.create') }}"><x-icon name="plus" />Start a new club</a></x-slot:actions>
    </x-page-head>
    @error('club')<x-note tone="bad">{{ $message }}</x-note>@enderror
    @if ($application)
        <x-note :tone="$application->club->status === 'pending' ? 'info' : 'bad'">
            Your application for {{ $application->club->name }}
            {{ $application->club->status === 'pending' ? 'is waiting for Student Affairs. You become president if it is approved.' : 'was not approved by Student Affairs.' }}
        </x-note>
    @endif

    <x-panel title="Your memberships">
        <div style="overflow-x: auto"><table class="tbl" style="min-width: 680px">
            <thead><tr><th>Club</th><th>Position</th><th>Joined</th><th>Advisor</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
            @forelse ($memberships as $m)
                <tr>
                    <td><a href="{{ route('clubs.show', $m->club) }}"><b style="font-weight: 600">{{ $m->club->name }}</b></a><br><span class="muted" style="font-size: 13px">{{ $m->club->members()->count() }} members</span></td>
                    <td>@if ($m->status === 'pending')<x-badge tone="warn">Pending approval</x-badge>@else{{ ucfirst($m->position) }}@endif</td>
                    <td>{{ $m->status === 'pending' ? 'Requested '.$m->created_at->format('j M') : $m->joined_at?->format('M Y') }}</td>
                    <td>{{ $m->club->advisor?->user->name ?? 'None' }}</td>
                    <td style="text-align: right">
                        @if ($m->status === 'pending')
                            <form method="post" action="{{ route('clubs.withdraw', $m->club) }}">@csrf<button class="btn btn-sm" type="submit">Withdraw</button></form>
                        @elseif ($m->position !== 'member')
                            <a class="btn btn-sm" href="{{ route('committee.members') }}">Manage</a>
                        @else
                            <form method="post" action="{{ route('clubs.leave', $m->club) }}" onsubmit="return confirm(@js('Leave '.$m->club->name.'?'))">@csrf<button class="btn btn-sm" type="submit">Leave club</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><x-empty>You are not in a club yet. Ask to join one below.</x-empty></td></tr>
            @endforelse
            </tbody>
        </table></div>
    </x-panel>

    <x-panel title="Find a club">
        <x-slot:toolbar>
            <form method="get" style="display: contents">
                <label class="search" style="background: #FFFFFF; max-width: 320px"><x-icon name="search" /><input type="search" name="q" value="{{ request('q') }}" placeholder="Find a club by name" aria-label="Find a club by name"></label>
                <span class="muted" style="margin-left: auto; font-size: 13px">{{ $clubs->count() }} clubs</span>
            </form>
        </x-slot:toolbar>
        <div style="overflow-x: auto"><table class="tbl" style="min-width: 680px">
            <thead><tr><th>Club</th><th>Members</th><th>Advisor</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
            @forelse ($clubs as $c)
                <tr>
                    <td><a href="{{ route('clubs.show', $c) }}"><b style="font-weight: 600">{{ $c->name }}</b></a><br><span class="muted" style="font-size: 13px">{{ $c->description }}</span></td>
                    <td>{{ $c->members_count }}</td>
                    <td>{{ $c->advisor?->user->name ?? 'None' }}</td>
                    <td style="text-align: right">
                        @if (isset($rejected[$c->id]) && $rejected[$c->id]->gt(now()->subDays(\App\Support\CampusSettings::rule('join_retry_days'))))
                            <span class="muted" style="font-size: 13px">Ask again from {{ $rejected[$c->id]->addDays(\App\Support\CampusSettings::rule('join_retry_days'))->format('j M') }}</span>
                        @else
                            <form method="post" action="{{ route('clubs.join', $c) }}">@csrf<button class="btn btn-sm btn-primary" type="submit">Ask to join</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4"><x-empty>No other clubs to join right now.</x-empty></td></tr>
            @endforelse
            </tbody>
        </table></div>
    </x-panel>
@endsection
