{{--
    Module 4: Facility Booking
    Author: Tan Jin Zhen (Member B)
    Booking pass with the QR code for check-in.
--}}
@extends('layouts.app')
@section('title', 'Booking pass')
@section('content')
    <x-page-head title="Booking pass" :crumbs="['My bookings' => route('bookings.mine'), $booking->reference() => '#']">
        <x-slot:actions><x-cal-link :date="$booking->start_datetime->toDateString()" label="See that day" /></x-slot:actions>
    </x-page-head>
    @error('booking')<x-note tone="bad">{{ $message }}</x-note>@enderror
    <x-panel :maxw="560" flex="0 1 560px" :pad="true">
        <div style="display: flex; justify-content: space-between; gap: 12px; align-items: start">
            <span><b style="font-size: 18px; font-weight: 600">{{ $booking->facility->name }}</b><br><span class="muted">{{ $booking->facility->venueName() }}, venue {{ $booking->facility->location }}</span></span>
            <x-status :value="$booking->status" />
        </div>
        @if ($qr)
            <div style="display: grid; place-items: center; gap: 6px; padding: 8px 0">
                <div style="width: 220px; height: 220px" role="img" aria-label="QR code for booking {{ $booking->reference() }}">{!! $qr !!}</div>
                <span class="muted" style="font-size: 13px">Show this code at the counter.</span>
            </div>
        @endif
        <dl style="margin: 0; display: grid; grid-template-columns: auto 1fr; gap: 8px 16px">
            <dt class="muted">Date</dt><dd style="margin: 0">{{ $booking->start_datetime->format('D, j M Y') }}</dd>
            <dt class="muted">Time</dt><dd style="margin: 0">{{ $booking->timeRange() }}</dd>
            <dt class="muted">Booked by</dt><dd style="margin: 0">{{ $booking->student?->user->name }}</dd>
            <dt class="muted">Reference</dt><dd style="margin: 0">{{ $booking->reference() }}</dd>
            @foreach ($booking->loans->whereIn('status', ['requested', 'collected']) as $loan)
                <dt class="muted">Equipment</dt><dd style="margin: 0">{{ $loan->lines->map(fn ($l) => $l->quantity.' x '.$l->equipment->name)->join(', ') }}</dd>
            @endforeach
        </dl>
        @if ($booking->status === 'confirmed')
            <x-note>Check-in opens at {{ $opens->format('H:i') }} and closes at {{ $closes->format('H:i') }}. If you don't check in by {{ $closes->format('H:i') }}, the slot is released and counted as a no-show.</x-note>
            <form method="post" action="{{ route('bookings.cancel', $booking) }}" onsubmit="return confirm('Cancel this booking?')" style="align-self: flex-end">@csrf<button class="btn" type="submit">Cancel booking</button></form>
        @endif
    </x-panel>
@endsection
