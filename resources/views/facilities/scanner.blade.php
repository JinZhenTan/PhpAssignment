{{--
    Module 4: Facility Booking
    Author: Tan Jin Zhen (Member B)
    Facility staff scan booking passes to check students in.
--}}
@extends('layouts.app')
@section('title', 'Check-in scanner')
@section('content')
    <x-page-head title="Check-in scanner" sub="Scan the student's pass with the counter scanner, or type the reference (BK-...)." />
    @error('booking')<x-note tone="bad">{{ $message }}</x-note>@enderror
    <div class="row">
        <x-panel title="Pass" :pad="true" :maxw="520">
            <form method="get" style="display: flex; gap: 8px">
                <input class="inp" name="code" value="{{ $code }}" placeholder="Scan or type the code" autofocus aria-label="Pass code">
                <button class="btn btn-primary" type="submit"><x-icon name="scan" />Look up</button>
            </form>
            @if ($code !== '' && ! $booking)
                <x-note tone="bad">No booking matches this code.</x-note>
            @elseif ($booking)
                <div style="display: flex; gap: 12px; align-items: center">
                    <span class="avatar" style="width: 48px; height: 48px">{{ $booking->student?->user->initials() }}</span>
                    <span><b style="font-weight: 600">{{ $booking->student?->user->name }}</b><br><span class="muted">{{ $booking->student?->student_no }}, {{ $booking->student?->programme }} Year {{ $booking->student?->year_of_study }}</span></span>
                    <span style="margin-left: auto"><x-status :value="$booking->status" /></span>
                </div>
                <dl style="margin: 0; display: grid; grid-template-columns: auto 1fr; gap: 6px 14px">
                    <dt class="muted">Booking</dt><dd style="margin: 0">{{ $booking->facility->name }}</dd>
                    <dt class="muted">Time</dt><dd style="margin: 0">{{ $booking->start_datetime->format('D j M') }}, {{ $booking->timeRange() }}</dd>
                    @foreach ($booking->loans->whereIn('status', ['requested']) as $loan)
                        <dt class="muted">Hand over</dt><dd style="margin: 0">{{ $loan->lines->map(fn ($l) => $l->quantity.' x '.$l->equipment->name)->join(', ') }}</dd>
                    @endforeach
                </dl>
                @if ($booking->can('checkIn'))
                    <span class="muted" style="font-size: 13px">Compare the name with the student's ID card before confirming.</span>
                    <form method="post" action="{{ route('bookings.checkin', $booking) }}">@csrf<button class="btn btn-primary" type="submit" style="width: 100%; justify-content: center; height: 36px">Confirm check-in</button></form>
                @endif
            @endif
        </x-panel>
        <x-panel title="Today's bookings" flex="1 1 360px">
            <table class="tbl"><thead><tr><th>Time</th><th>Facility</th><th>Student</th><th>Status</th></tr></thead><tbody>
            @forelse ($today as $b)
                <tr><td>{{ $b->timeRange() }}</td><td>{{ $b->facility->name }}</td><td>{{ $b->student?->user->name }}</td><td><x-status :value="$b->status" /></td></tr>
            @empty <tr><td colspan="4"><x-empty>No bookings today.</x-empty></td></tr> @endforelse
            </tbody></table>
        </x-panel>
    </div>
@endsection
