{{--
    Module 6: Event Registration, Attendance and Merit
    Author: Tang Jun Ping (Member C)
    Event details, registration and the waitlist.
--}}
@extends('layouts.app')
@section('title', $event->title)
@section('content')
    <x-page-head :title="$event->title" :crumbs="['Events' => route('events.index'), $event->title => '#']" :sub="'Organised by '.$event->club->name">
        <x-slot:actions><a class="btn" href="{{ route('clubs.show', $event->club) }}"><x-icon name="club" />About the club</a><x-cal-link :date="$event->start_datetime->toDateString()" label="See that day" /></x-slot:actions>
    </x-page-head>
    @error('event')<x-note tone="bad">{{ $message }}</x-note>@enderror
    @if ($event->status === 'cancelled')<x-note tone="bad">This event is cancelled. {{ $event->rejection_reason }}</x-note>@endif
    <div class="row">
        <x-panel title="About this event" :pad="true">
            <p style="margin: 0; white-space: pre-line">{{ $event->description }}</p>
            <dl style="margin: 0; display: grid; grid-template-columns: auto 1fr; gap: 8px 16px">
                <dt class="muted">Date</dt><dd style="margin: 0">{{ $event->start_datetime->format('l, j F Y') }}</dd>
                <dt class="muted">Time</dt><dd style="margin: 0">{{ $event->start_datetime->format('H:i') }} to {{ $event->end_datetime->format('H:i') }}</dd>
                <dt class="muted">Venue</dt><dd style="margin: 0">{{ $venue['facility']['name'] ?? $event->venueBooking?->facility->name }}, {{ $venue['facility']['venue'] ?? '' }}</dd>
                <dt class="muted">Places</dt><dd style="margin: 0">{{ $event->taken }} of {{ $event->quota }} taken</dd>
                <dt class="muted">Merit</dt><dd style="margin: 0">{{ $event->merit_points }} points for attending, scanned at the door</dd>
                <dt class="muted">Contact</dt><dd style="margin: 0">{{ $contact ?? 'The club committee' }}, president</dd>
            </dl>
        </x-panel>
        <x-panel title="Registration" :pad="true" flex="1 1 300px" :maxw="380">
            @if ($mine && $mine->status !== 'cancelled')
                <span>You are <b style="font-weight: 600">{{ $mine->status }}</b>.</span>
                <a class="btn btn-primary" href="{{ route('events.ticket', $mine) }}" style="justify-content: center">Show my ticket</a>
            @elseif ($blocker)
                <x-note tone="warn">{{ $blocker }}</x-note>
            @else
                <span>{{ max(0, $event->quota - $event->taken) }} places left. Registration closes when the event starts.</span>
                <form method="post" action="{{ route('events.register', $event) }}">@csrf<button class="btn btn-primary" type="submit" style="width: 100%; justify-content: center; height: 36px">{{ $event->taken >= $event->quota ? 'Join the waitlist' : 'Register' }}</button></form>
                <span class="muted" style="font-size: 13px">You get a ticket with a QR code. Merit is only given if your ticket is scanned at the event.</span>
            @endif
        </x-panel>
    </div>
@endsection
