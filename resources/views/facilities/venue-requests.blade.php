{{--
    Module 4: Facility Booking
    Author: Tan Jin Zhen (Member B)
    Facility staff approve or reject venues requested for events.
--}}
@extends('layouts.app')
@section('title', 'Venue requests')
@section('content')
    <x-page-head title="Venue requests" sub="Club bookings wait here until you decide. Event details come from the events service.">
        <x-slot:actions><x-cal-link :show="['booking']" view="week" /></x-slot:actions>
    </x-page-head>
    @error('booking')<x-note tone="bad">{{ $message }}</x-note>@enderror
    <div class="tabs" style="border-bottom: 1px solid #D9DEE4">
        <a href="{{ route('venue-requests.index') }}" @if ($tab === 'pending') aria-current="page" @endif>Pending <x-badge>{{ $pendingCount }}</x-badge></a>
        <a href="{{ route('venue-requests.index', ['tab' => 'confirmed']) }}" @if ($tab === 'confirmed') aria-current="page" @endif>Approved</a>
        <a href="{{ route('venue-requests.index', ['tab' => 'rejected']) }}" @if ($tab === 'rejected') aria-current="page" @endif>Rejected</a>
    </div>
    <x-panel>
        <div style="overflow-x: auto"><table class="tbl" style="min-width: 880px">
            <thead><tr><th>Event</th><th>Venue and time</th><th>Event approval</th><th>Clashes</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
            @forelse ($requests as $r)
                <tr>
                    <td>@if ($r->eventInfo)<b style="font-weight: 600">{{ $r->eventInfo['title'] }}</b><br><span class="muted" style="font-size: 13px">{{ $r->eventInfo['clubName'] ?? '' }}</span>@else<span class="muted">Event #{{ $r->event_id }} (events service unavailable)</span>@endif</td>
                    <td>{{ $r->facility->name }}, venue {{ $r->facility->location }}<br><span class="muted" style="font-size: 13px">{{ $r->start_datetime->format('D j M') }}, {{ $r->timeRange() }}</span></td>
                    <td>@if ($r->eventInfo)<x-status :value="$r->eventInfo['eventStatus']" />@endif</td>
                    <td>@if ($r->clashList->isEmpty()) None @else {{ $r->clashList->count() }}: {{ $r->clashList->map(fn ($c) => $c->facility->name.' '.$c->start_datetime->format('H:i').' ('.$c->booking_type.')')->join(', ') }} @endif</td>
                    <td style="text-align: right">
                        @if ($r->can('approve'))
                            <form method="post" action="{{ route('venue-requests.decide', $r) }}" style="display: flex; gap: 6px; justify-content: flex-end">@csrf
                                <button class="btn btn-sm" name="decision" value="reject" type="submit">Reject</button>
                                <button class="btn btn-sm btn-primary" name="decision" value="approve" type="submit">Approve</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><x-empty>No {{ $tab === 'confirmed' ? 'approved' : $tab }} venue requests.</x-empty></td></tr>
            @endforelse
            </tbody>
        </table></div>
        <x-slot:foot><span class="muted">Approving cancels clashing student bookings; they do not count as no-shows.</span>{{ $requests->links('partials.pager') }}</x-slot:foot>
    </x-panel>
@endsection
