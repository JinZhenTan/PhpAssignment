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
    @foreach (['event', 'reason'] as $field)@error($field)<x-note tone="bad">{{ $message }}</x-note>@enderror @endforeach
    @unless ($canPropose)<x-note>Only the president or secretary proposes events. You can see your club's proposals here.</x-note>@endunless
    <x-panel>
        <div style="overflow-x: auto"><table class="tbl" style="min-width: 960px">
            <thead><tr><th>Event</th><th>Date</th><th>Venue</th><th>Event approval</th><th>Venue booking</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
            @forelse ($events as $e)
                <tr>
                    <td><b style="font-weight: 600">{{ $e->title }}</b><br><span class="muted" style="font-size: 13px">{{ $e->status === 'completed' ? 'Held, '.$e->attended.' attended' : 'Quota '.$e->quota }}</span>
                        @if ($e->rejection_reason)<br><span class="err">{{ $e->rejection_reason }}</span>@endif</td>
                    <td style="white-space: nowrap">{{ $e->start_datetime->format('D j M') }}<br><span class="muted" style="font-size: 13px">{{ $e->start_datetime->format('H:i') }} to {{ $e->end_datetime->format('H:i') }}</span></td>
                    <td>{{ $e->venueBooking?->facility->name ?? 'Not requested' }}</td>
                    <td>@if ($e->status === 'pending')<x-badge tone="warn">With advisor</x-badge>@else<x-status :value="$e->status" />@endif</td>
                    <td>@if ($e->venueBooking)<x-status :value="$e->venueBooking->status" />@else<span class="muted">Not requested</span>@endif</td>
                    <td style="width: 200px"><div style="display: flex; flex-wrap: wrap; gap: 6px; justify-content: flex-end">
                        @if ($e->status === 'draft' && $canPropose)<a class="btn btn-sm" href="{{ route('proposals.edit', $e) }}">Edit</a>
                        @elseif ($e->status === 'approved')<a class="btn btn-sm" href="{{ route('attendance.scanner', ['event' => $e->id]) }}">Scan tickets</a>@endif
                        @if (in_array($e->status, ['approved', 'completed'], true))<a class="btn btn-sm" href="{{ route('proposals.attendees', $e) }}">Attendees</a>@endif
                        @if ($canPropose && in_array($e->status, ['pending', 'approved'], true) && $e->start_datetime->isFuture())
                            <form method="post" action="{{ route('proposals.cancel', $e) }}" onsubmit="var r = prompt(@js('Why cancel '.$e->title.'? Students with a place will see this reason.')); if (! r) return false; this.reason.value = r;">
                                @csrf<input type="hidden" name="reason"><button class="btn btn-sm btn-danger" type="submit">Cancel event</button>
                            </form>
                        @endif
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty>No proposals yet.</x-empty></td></tr>
            @endforelse
            </tbody>
        </table></div>
    </x-panel>
@endsection
