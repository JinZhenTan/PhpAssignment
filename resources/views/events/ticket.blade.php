{{--
    Module 6: Event Registration, Attendance and Merit
    Author: Tang Jun Ping (Member C)
    A student's event ticket with its QR code.
--}}
@extends('layouts.app')
@section('title', 'Event ticket')
@section('content')
    <x-page-head title="Event ticket" :crumbs="['Events' => route('events.index'), $reg->event->title => route('events.show', $reg->event)]">
        <x-slot:actions><x-cal-link :date="$reg->event->start_datetime->toDateString()" label="See that day" /></x-slot:actions>
    </x-page-head>
    @error('event')<x-note tone="bad">{{ $message }}</x-note>@enderror
    <x-panel :maxw="560" flex="0 1 560px" :pad="true">
        <div style="display: flex; justify-content: space-between; gap: 12px; align-items: start">
            <span><b style="font-size: 18px; font-weight: 600">{{ $reg->event->title }}</b><br><span class="muted">{{ $reg->event->club->name }}, {{ $reg->event->venueBooking?->facility->name }}</span></span>
            @if ($reg->attendance)<x-badge tone="ok">Attended</x-badge>@else<x-status :value="$reg->status" />@endif
        </div>
        @if ($qr)
            <div style="display: grid; place-items: center; gap: 6px; padding: 8px 0">
                <div style="width: 220px; height: 220px" role="img" aria-label="QR code for ticket EV-{{ $reg->event_id }}-{{ $reg->id }}">{!! $qr !!}</div>
                <span class="muted" style="font-size: 13px">Show this code at the door.</span>
            </div>
        @elseif ($reg->status === 'waitlisted')
            <x-note>You are on the waitlist. If someone cancels, you move up automatically and your ticket appears here.</x-note>
        @endif
        <dl style="margin: 0; display: grid; grid-template-columns: auto 1fr; gap: 8px 16px">
            <dt class="muted">Date</dt><dd style="margin: 0">{{ $reg->event->start_datetime->format('D, j M Y') }}</dd>
            <dt class="muted">Time</dt><dd style="margin: 0">{{ $reg->event->start_datetime->format('H:i') }} to {{ $reg->event->end_datetime->format('H:i') }}</dd>
            <dt class="muted">Attendee</dt><dd style="margin: 0">{{ $reg->student->user->name }}</dd>
            <dt class="muted">Reference</dt><dd style="margin: 0">EV-{{ $reg->event_id }}-{{ $reg->id }}</dd>
            <dt class="muted">Merit</dt><dd style="margin: 0">{{ $reg->attendance?->meritRecord ? $reg->attendance->meritRecord->points.' points awarded' : $reg->event->merit_points.' points when your ticket is scanned' }}</dd>
        </dl>
        @if (in_array($reg->status, ['registered', 'waitlisted']) && ! $reg->attendance && $reg->event->start_datetime->isFuture())
            <form method="post" action="{{ route('events.cancel', $reg) }}" onsubmit="return confirm('Cancel your registration?')" style="align-self: flex-end">@csrf<button class="btn" type="submit">Cancel registration</button></form>
        @endif
    </x-panel>
@endsection
