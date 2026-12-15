{{--
    Module 8: Equipment Loan and Return
    Author: Ng Wei Hong (Member D)
    A student requests equipment to borrow.
--}}
@extends('layouts.app')
@section('title', 'Borrow equipment')
@section('content')
    <x-page-head title="Borrow equipment" :sub="'Collect at the '.\App\Support\CampusSettings::get('equipment_counter').'. Up to '.$limit.' tagged items at a time, returned by '.\App\Support\CampusSettings::rule('loan_return_time').' the same day or the end of your booking.'">
        <x-slot:actions><a class="btn" href="{{ route('loans.mine') }}"><x-icon name="clock" />My loans</a></x-slot:actions>
    </x-page-head>
    @error('loan')<x-note tone="bad">{{ $message }}</x-note>@enderror
    @if ($block)<x-note tone="bad">{{ $block }}</x-note>@endif
    <form method="post" action="{{ route('loans.store') }}" class="row">
        @csrf
        <x-panel>
            <div style="overflow-x: auto"><table class="tbl" style="min-width: 560px">
                <thead><tr><th>Item</th><th>Available now</th><th style="width: 120px">How many</th></tr></thead>
                @foreach ($equipment as $category => $list)
                    <tbody><tr><th colspan="3" style="background: #F6F8FA">{{ $category }}</th></tr>
                    @foreach ($list as $e)
                        <tr>
                            <td><b style="font-weight: 600">{{ $e->name }}</b><br><span class="muted" style="font-size: 13px">{{ $e->is_tracked ? 'Tracked by tag, must be returned' : 'Consumable, not returned' }}</span></td>
                            <td>{{ $e->availableNow }}</td>
                            <td><select class="inp" name="qty[{{ $e->id }}]" aria-label="How many {{ $e->name }}" @disabled($e->availableNow === 0 || $block)>
                                @for ($i = 0; $i <= min($e->max_per_loan, $e->availableNow); $i++)<option value="{{ $i }}" @selected(old('qty.'.$e->id) == $i)>{{ $i }}</option>@endfor</select></td>
                        </tr>
                    @endforeach
                    </tbody>
                @endforeach
            </table></div>
        </x-panel>
        <x-panel title="Your request" :pad="true" flex="1 1 300px" :maxw="380">
            <span>You hold {{ $inUse }} of {{ $limit }} tagged items now.</span>
            <label class="fld"><span>For a booking today (optional)</span>
                <select class="inp" name="booking_id"><option value="">No booking, return by {{ \App\Support\CampusSettings::rule('loan_return_time') }} today</option>
                    @foreach ($bookings as $b)<option value="{{ $b->id }}" @selected(old('booking_id') == $b->id)>{{ $b->facility->name }}, {{ $b->start_datetime->format('D j M') }} {{ $b->timeRange() }}</option>@endforeach</select>
                <small>Linked items are due back when the booking ends. For a booking on another day, borrow on that day.</small></label>
            <button class="btn btn-primary" type="submit" @disabled($block) style="justify-content: center; height: 36px">Request items</button>
            <span class="muted" style="font-size: 13px">Show your loan code at the counter. Late or damaged returns count toward a borrowing ban.</span>
        </x-panel>
    </form>
@endsection
