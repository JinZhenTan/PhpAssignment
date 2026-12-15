{{--
    Overview pages (shared by all members).
    Author: Ng Shao Kang (Member A)
    Dashboard for staff and Student Affairs, with each member's figures.
--}}
@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    @include('home._greeting')
    @isset($clubApps)
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 16px">
            <a class="panel" href="{{ route('club-applications.index') }}" style="padding: 16px; color: inherit; text-decoration: none"><span class="muted">Club applications</span><br><b style="font-size: 28px; font-weight: 600">{{ $clubApps }}</b></a>
            <a class="panel" href="{{ route('admin.events.index') }}" style="padding: 16px; color: inherit; text-decoration: none"><span class="muted">Event proposals waiting</span><br><b style="font-size: 28px; font-weight: 600">{{ $eventApps }}</b></a>
            <a class="panel" href="{{ route('restrictions.index') }}" style="padding: 16px; color: inherit; text-decoration: none"><span class="muted">Active bans</span><br><b style="font-size: 28px; font-weight: 600">{{ $bans }}</b></a>
        </div>
        @foreach ($noPresident as $name)<x-note tone="warn">{{ $name }} has no active president. <a href="{{ route('admin.clubs.index') }}">Appoint one</a>.</x-note>@endforeach
    @endisset
    @include('calendar._strip')
    @isset($today)
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 16px">
            <div class="panel" style="padding: 16px"><span class="muted">Bookings today</span><br><b style="font-size: 28px; font-weight: 600">{{ $today->count() }}</b><br><span class="muted" style="font-size: 13px">{{ $today->where('status', 'checked_in')->count() }} checked in so far</span></div>
            <div class="panel" style="padding: 16px"><span class="muted">No-shows today</span><br><b style="font-size: 28px; font-weight: 600">{{ $today->where('status', 'no_show')->count() }}</b></div>
            <a class="panel" href="{{ route('loans.counter') }}" style="padding: 16px; color: inherit; text-decoration: none"><span class="muted">Equipment on loan</span><br><b style="font-size: 28px; font-weight: 600">{{ $onLoan->count() }}</b><br><span class="muted" style="font-size: 13px">{{ $onLoan->where('status', 'overdue')->count() }} overdue, {{ $toCollect }} to collect</span></a>
            <a class="panel" href="{{ route('faults.index') }}" style="padding: 16px; color: inherit; text-decoration: none"><span class="muted">Open fault reports</span><br><b style="font-size: 28px; font-weight: 600">{{ $openFaults }}</b><br><span class="muted" style="font-size: 13px">{{ $closed }} {{ Str::plural('facility', $closed) }} closed</span></a>
        </div>
        <div class="row">
            <x-panel title="Venue requests from clubs">
                <x-slot:link><a href="{{ route('venue-requests.index') }}">All requests</a></x-slot:link>
                <table class="tbl"><thead><tr><th>Venue</th><th>Date and time</th></tr></thead><tbody>
                @forelse ($venues as $v)<tr><td>{{ $v->facility->name }}</td><td>{{ $v->start_datetime->format('D j M') }}, {{ $v->timeRange() }}</td></tr>
                @empty <tr><td colspan="2"><x-empty>No venue requests waiting.</x-empty></td></tr> @endforelse
                </tbody></table>
            </x-panel>
            <x-panel title="Fault reports" flex="1 1 320px">
                <x-slot:link><a href="{{ route('faults.index') }}">View all</a></x-slot:link>
                @forelse ($faults as $f)
                    <div style="padding: 10px 16px; border-bottom: 1px solid #EAEEF2"><b style="font-weight: 600">{{ $f->facility->name }}</b> <x-status :value="$f->status" /><br><span class="muted" style="font-size: 13px">{{ \Illuminate\Support\Str::limit($f->description, 60) }} Reported by {{ $f->reporter->name }}, {{ $f->created_at->format('j M') }}.</span></div>
                @empty <x-empty>No open faults.</x-empty> @endforelse
            </x-panel>
        </div>
    @endisset
    @isset($advised)
        <div class="row">
            <x-panel title="Clubs I advise" flex="1 1 320px">
                <table class="tbl"><thead><tr><th>Club</th><th>Members</th></tr></thead><tbody>
                @foreach ($advised as $c)<tr><td>{{ $c->name }}</td><td>{{ $c->members }}</td></tr>@endforeach
                </tbody></table>
            </x-panel>
            <x-panel title="Proposals to review" flex="1 1 320px">
                <x-slot:link><a href="{{ route('advisor.proposals') }}">All proposals</a></x-slot:link>
                @forelse ($toReview as $e)
                    <a href="{{ route('proposals.review', $e) }}" style="display: block; padding: 10px 16px; border-bottom: 1px solid #EAEEF2; color: inherit; text-decoration: none"><b style="font-weight: 600">{{ $e->title }}</b><br><span class="muted" style="font-size: 13px">{{ $e->club->name }}, {{ $e->start_datetime->format('D j M') }}</span></a>
                @empty <x-empty>Nothing to review.</x-empty> @endforelse
            </x-panel>
        </div>
    @endisset
    @if (! isset($today) && ! isset($advised) && ! isset($clubApps))
        <x-panel :pad="true">You have no club or facility duties yet. Student Affairs sets these up.</x-panel>
    @endif
@endsection
