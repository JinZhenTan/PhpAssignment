{{--
    Module 4: Facility Booking
    Author: Tan Jin Zhen (Member B)
    A student's bookings.
--}}
@extends('layouts.app')
@section('title', 'My bookings')
@section('content')
    <x-page-head title="My bookings" sub="Up to 2 hours per booking, booked up to 7 days ahead, one per facility type per day.">
        <x-slot:actions><x-cal-link :show="['booking']" /><a class="btn btn-primary" href="{{ route('facilities.map') }}"><x-icon name="plus" />Book a facility</a></x-slot:actions>
    </x-page-head>
    @error('booking')<x-note tone="bad">{{ $message }}</x-note>@enderror
    <div class="tabs" style="border-bottom: 1px solid #D9DEE4">
        <a href="{{ route('bookings.mine') }}" @if ($tab === 'upcoming') aria-current="page" @endif>Upcoming <x-badge>{{ $upcomingCount }}</x-badge></a>
        <a href="{{ route('bookings.mine', ['tab' => 'past']) }}" @if ($tab === 'past') aria-current="page" @endif>Past</a>
        <a href="{{ route('bookings.mine', ['tab' => 'cancelled']) }}" @if ($tab === 'cancelled') aria-current="page" @endif>Cancelled</a>
    </div>
    <div class="row">
        <x-panel>
            <div style="overflow-x: auto"><table class="tbl" style="min-width: 640px">
                <thead><tr><th>Date and time</th><th>Facility</th><th>Venue</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                @forelse ($bookings as $b)
                    <tr>
                        <td><b style="font-weight: 600">{{ $b->start_datetime->format('D j M') }}</b><br><span class="muted">{{ $b->timeRange() }}</span></td>
                        <td>{{ $b->facility->name }}</td>
                        <td>{{ $b->facility->venueName() }}, venue {{ $b->facility->location }}</td>
                        <td><x-status :value="$b->status" /></td>
                        <td style="text-align: right; white-space: nowrap">
                            @if ($b->status === 'confirmed')
                                <a class="btn btn-sm" href="{{ route('bookings.pass', $b) }}">Show pass</a>
                                <form method="post" action="{{ route('bookings.cancel', $b) }}" style="display: inline" onsubmit="return confirm('Cancel this booking?')">@csrf<button class="btn btn-sm" type="submit">Cancel</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty>No {{ $tab }} bookings. <a href="{{ route('facilities.map') }}">Book a facility</a>.</x-empty></td></tr>
                @endforelse
                </tbody>
            </table></div>
            <x-slot:foot><span class="muted">Cancel at least {{ \App\Support\CampusSettings::rule('cancel_before_minutes') }} minutes before the start, or check in, or it counts as a no-show.</span>{{ $bookings->links('partials.pager') }}</x-slot:foot>
        </x-panel>
        <x-panel title="Your record" :pad="true" flex="1 1 260px" :maxw="340">
            <dl style="margin: 0; display: grid; grid-template-columns: auto 1fr; gap: 8px 14px">
                <dt class="muted">No-shows, last {{ \App\Support\CampusSettings::rule('noshow_period_days') }} days</dt><dd style="margin: 0">{{ $noShows }} of {{ \App\Support\CampusSettings::rule('noshow_limit') }}</dd>
                <dt class="muted">Booking status</dt><dd style="margin: 0">@if (! $ban) <span class="muted">Unknown</span> @elseif ($ban['restricted']) <x-badge tone="bad">Banned until {{ \Carbon\Carbon::parse($ban['endDate'])->format('j M') }}</x-badge> @else <x-badge tone="ok">Allowed</x-badge> @endif</dd>
            </dl>
            <span class="muted" style="font-size: 13px">A third no-show within {{ \App\Support\CampusSettings::rule('noshow_period_days') }} days stops new bookings for {{ \App\Support\CampusSettings::rule('booking_ban_days') }} days.</span>
        </x-panel>
    </div>
@endsection
