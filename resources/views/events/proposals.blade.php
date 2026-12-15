{{--
    Module 5: Event Proposal and Approval
    Author: Tang Jun Ping (Member C)
    A club's event proposals and their status.
--}}
@extends('layouts.app')
@section('title', 'Event proposals')
@section('content')
    <x-page-head title="Event proposals" :crumbs="[$club->name => route('committee.members'), 'Event proposals' => '#']" sub="Submitting a proposal also requests the venue. Students can register once both are approved.">
        <x-slot:actions><x-cal-link :show="['club', 'event']" />@if ($canPropose)<a class="btn btn-primary" href="{{ route('proposals.create') }}"><x-icon name="plus" />New proposal</a>@endif</x-slot:actions>
    </x-page-head>
    @unless ($canPropose)<x-note>Only the president or secretary proposes events. You can see your club's proposals here.</x-note>@endunless
    <x-panel>
        <div style="overflow-x: auto"><table class="tbl" style="min-width: 820px">
            <thead><tr><th>Event</th><th>Date</th><th>Venue</th><th>Event approval</th><th>Venue booking</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
            @forelse ($events as $e)
                <tr>
                    <td><b style="font-weight: 600">{{ $e->title }}</b><br><span class="muted" style="font-size: 13px">{{ $e->status === 'completed' ? 'Held, '.$e->attended.' attended' : 'Quota '.$e->quota }}</span>
                        @if ($e->rejection_reason)<br><span class="err">{{ $e->rejection_reason }}</span>@endif</td>
                    <td>{{ $e->start_datetime->format('D j M') }}<br><span class="muted" style="font-size: 13px">{{ $e->start_datetime->format('H:i') }} to {{ $e->end_datetime->format('H:i') }}</span></td>
                    <td>{{ $e->venueBooking?->facility->name ?? 'Not requested' }}</td>
                    <td>@if ($e->status === 'pending')<x-badge tone="warn">With advisor</x-badge>@else<x-status :value="$e->status" />@endif</td>
                    <td>@if ($e->venueBooking)<x-status :value="$e->venueBooking->status" />@else<span class="muted">Not requested</span>@endif</td>
                    <td style="text-align: right; white-space: nowrap">
                        @if ($e->status === 'draft' && $canPropose)<a class="btn btn-sm" href="{{ route('proposals.edit', $e) }}">Edit</a>
                        @elseif ($e->status === 'approved')<a class="btn btn-sm" href="{{ route('attendance.scanner', ['event' => $e->id]) }}">Scan tickets</a>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty>No proposals yet.</x-empty></td></tr>
            @endforelse
            </tbody>
        </table></div>
    </x-panel>
@endsection
