{{--
    Overview pages (shared by all members).
    Author: Ng Shao Kang (Member A)
    Student overview, with each member's figures.
--}}
@extends('layouts.app')
@section('title', 'Overview')
@section('content')
    @include('home._greeting')
    @foreach ($bans as $b)<x-note tone="bad">{{ $b->type === 'booking_ban' ? 'Booking' : 'Borrowing' }} is stopped until {{ $b->end_date?->format('j M') }}: {{ $b->reason }}</x-note>@endforeach
    @if ($pendingRequests)<x-note>{{ $pendingRequests }} {{ \Illuminate\Support\Str::plural('student', $pendingRequests) }} asked to join {{ $committee->club->name }}. <a href="{{ route('committee.requests') }}">Review join requests</a>.</x-note>@endif
    @include('calendar._strip')
    <div class="row">
        <x-panel title="Next bookings" flex="1 1 320px">
            <x-slot:link><a href="{{ route('facilities.map') }}">Book a facility</a></x-slot:link>
            @forelse ($bookings as $b)
                <a href="{{ route('bookings.pass', $b) }}" style="display: flex; justify-content: space-between; gap: 8px; padding: 10px 16px; border-bottom: 1px solid #EAEEF2; color: inherit; text-decoration: none">
                    <span><b style="font-weight: 600">{{ $b->facility->name }}</b><br><span class="muted" style="font-size: 13px">{{ $b->start_datetime->format('D j M') }}, {{ $b->timeRange() }}</span></span><x-status value="confirmed" /></a>
            @empty <x-empty>No upcoming bookings.</x-empty> @endforelse
        </x-panel>
        <x-panel title="My events" flex="1 1 320px">
            <x-slot:link><a href="{{ route('events.index') }}">Find events</a></x-slot:link>
            @forelse ($tickets as $t)
                <a href="{{ route('events.ticket', $t) }}" style="display: flex; justify-content: space-between; gap: 8px; padding: 10px 16px; border-bottom: 1px solid #EAEEF2; color: inherit; text-decoration: none">
                    <span><b style="font-weight: 600">{{ $t->event->title }}</b><br><span class="muted" style="font-size: 13px">{{ $t->event->start_datetime->format('D j M, H:i') }}</span></span><x-status :value="$t->status" /></a>
            @empty <x-empty>Not registered for any event.</x-empty> @endforelse
        </x-panel>
    </div>
    <div class="row">
        <x-panel title="Equipment" flex="1 1 320px">
            <x-slot:link><a href="{{ route('loans.create') }}">Borrow</a></x-slot:link>
            @forelse ($loans as $l)
                <div style="display: flex; justify-content: space-between; gap: 8px; padding: 10px 16px; border-bottom: 1px solid #EAEEF2">
                    <span><b style="font-weight: 600">LN-{{ $l->id }}</b> {{ $l->lines->map(fn ($x) => $x->item?->item_code ?? $x->quantity.' x '.$x->equipment->name)->join(', ') }}<br><span class="muted" style="font-size: 13px">Due {{ $l->due_at->format('D H:i') }}</span></span><x-status :value="$l->status" /></div>
            @empty <x-empty>No equipment out.</x-empty> @endforelse
        </x-panel>
        <x-panel title="Merit" :pad="true" flex="1 1 320px">
            <b style="font-size: 32px; font-weight: 600">{{ $merit ?? 'Unavailable' }}</b>
            <span class="muted">points from scanned event attendance. <a href="{{ route('merit.mine') }}">See history</a></span>
        </x-panel>
    </div>
@endsection
