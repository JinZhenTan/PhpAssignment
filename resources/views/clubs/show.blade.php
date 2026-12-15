{{--
    Module 2: Club Management
    Author: Ng Shao Kang (Member A)
    A club's own page: what it does, its committee and advisor, and its events.
--}}
@extends('layouts.app')
@section('title', $club->name)
@section('content')
    <x-page-head :title="$club->name" :crumbs="$me->role === 'student' ? ['My clubs' => route('clubs.mine'), $club->name => '#'] : [$club->name => '#']"
                 :sub="$memberCount.' members'.($club->advisor ? ', advised by '.$club->advisor->user->name : '')">
        @if ($me->role === 'student' && $club->status === 'approved')
            <x-slot:actions>
                @if ($membership?->status === 'approved')
                    @if ($membership->position === 'member')
                        <form method="post" action="{{ route('clubs.leave', $club) }}" onsubmit="return confirm(@js('Leave '.$club->name.'?'))">@csrf<button class="btn" type="submit">Leave club</button></form>
                    @else
                        <a class="btn" href="{{ route('committee.members') }}">Manage club</a>
                    @endif
                @elseif ($membership?->status === 'pending')
                    <form method="post" action="{{ route('clubs.withdraw', $club) }}">@csrf<button class="btn" type="submit">Withdraw request</button></form>
                @elseif ($askAgainOn)
                    <span class="muted">You can ask to join again from {{ $askAgainOn->format('j M') }}.</span>
                @else
                    <form method="post" action="{{ route('clubs.join', $club) }}">@csrf<button class="btn btn-primary" type="submit"><x-icon name="plus" />Ask to join</button></form>
                @endif
            </x-slot:actions>
        @endif
    </x-page-head>
    @error('club')<x-note tone="bad">{{ $message }}</x-note>@enderror
    @if ($club->status !== 'approved')<x-note tone="warn">This club is {{ $club->status }}. It cannot take members or run events.</x-note>@endif
    @if ($membership?->status === 'pending')<x-note>Your request to join is waiting for the committee.</x-note>@endif

    <div class="row">
        <x-panel title="About" :pad="true">
            <p style="margin: 0; white-space: pre-line">{{ $club->description ?: 'No description yet.' }}</p>
            <dl style="margin: 0; display: grid; grid-template-columns: auto 1fr; gap: 8px 16px">
                <dt class="muted">Members</dt><dd style="margin: 0">{{ $memberCount }}</dd>
                <dt class="muted">Advisor</dt><dd style="margin: 0">{{ $club->advisor?->user->name ?? 'None' }}</dd>
                <dt class="muted">Started</dt><dd style="margin: 0">{{ $club->created_at->format('F Y') }}</dd>
            </dl>
        </x-panel>
        <x-panel title="Committee" flex="1 1 300px" :maxw="380">
            <ul class="plain-list">
                @forelse ($committee as $c)
                    <li><b style="font-weight: 600">{{ $c->student->user->name }}</b> <span class="muted">{{ ucfirst($c->position) }}</span></li>
                @empty
                    <li class="muted">No committee yet.</li>
                @endforelse
            </ul>
        </x-panel>
    </div>

    <x-panel title="Upcoming events">
        <div style="overflow-x: auto"><table class="tbl" style="min-width: 560px">
            <thead><tr><th>Event</th><th>Date</th><th>Venue</th><th>Merit</th></tr></thead>
            <tbody>
            @forelse ($upcoming as $e)
                <tr>
                    <td><a href="{{ route('events.show', $e) }}"><b style="font-weight: 600">{{ $e->title }}</b></a></td>
                    <td>{{ $e->start_datetime->format('D j M, H:i') }}</td>
                    <td>{{ $e->venueBooking?->facility->name }}</td>
                    <td>{{ $e->merit_points }}</td>
                </tr>
            @empty
                <tr><td colspan="4"><x-empty>No upcoming events open for registration.</x-empty></td></tr>
            @endforelse
            </tbody>
        </table></div>
    </x-panel>

    @if ($past->isNotEmpty())
        <x-panel title="Recent events">
            <div style="overflow-x: auto"><table class="tbl" style="min-width: 480px">
                <thead><tr><th>Event</th><th>Date</th><th>Attended</th></tr></thead>
                <tbody>
                @foreach ($past as $e)
                    <tr><td>{{ $e->title }}</td><td>{{ $e->start_datetime->format('j M Y') }}</td><td>{{ $e->attended }}</td></tr>
                @endforeach
                </tbody>
            </table></div>
        </x-panel>
    @endif
@endsection
