{{--
    Module 4: Facility Booking
    Author: Tan Jin Zhen (Member B)
    Pick a day and time slot to book a facility.
--}}
@extends('layouts.app')
@section('title', 'Book '.$facility->name)
@section('content')
    <x-page-head :title="'Book '.$facility->name" :crumbs="['Campus map' => route('facilities.map', ['venue' => $facility->location]), $facility->venueName() => '#']"
        :sub="'Up to '.$facility->max_hours_per_booking.' hours, up to '.$facility->advance_days.' days ahead, one booking of this type a day.'">
        <x-slot:actions><x-cal-link :show="['booking']" view="week" :facility="$facility->id" label="When is it free?" /></x-slot:actions>
    </x-page-head>
    @error('booking')<x-note tone="bad">{{ $message }}</x-note>@enderror
    @if ($facility->status !== 'available')<x-note tone="warn">{{ $facility->name }} is {{ str_replace('_', ' ', $facility->status) }}. It cannot be booked right now.</x-note>
    @elseif (! $facility->isOpen())<x-note tone="warn">{{ $facility->parent->name }} is closed, so {{ $facility->name }} inside it cannot be booked right now.</x-note>@endif
    <div class="row">
        <x-panel title="Choose a date and time">
            <nav class="tabs" style="padding: 0 8px; border-bottom: 1px solid #D9DEE4; overflow-x: auto" aria-label="Dates">
                @foreach ($days as $d)
                    <a href="{{ route('facilities.slot', [$facility, 'date' => $d->toDateString()]) }}" @if ($d->isSameDay($date)) aria-current="page" @endif style="text-align: center; line-height: 1.2">{{ $d->format('D') }}<br><b>{{ $d->format('j M') }}</b></a>
                @endforeach
            </nav>
            <form method="get" class="panel-body">
                <input type="hidden" name="date" value="{{ $date->toDateString() }}">
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(118px, 1fr)); gap: 8px">
                    @foreach ($hours as $h)
                        @php $free = $h['state'] === 'Free'; $picked = $start && $start->eq($h['time']); @endphp
                        <label style="border: 1px solid {{ $picked ? '#154C9E' : '#D0D7DE' }}; border-radius: 6px; padding: 8px 10px; display: flex; gap: 8px; align-items: center; background: {{ $free ? ($picked ? '#E8F0FB' : '#FFFFFF') : '#F6F8FA' }}; color: {{ $free ? '#1F2328' : '#8C959F' }}; cursor: {{ $free ? 'pointer' : 'default' }}">
                            <input type="radio" name="start" value="{{ $h['time']->format('H:i') }}" @disabled(! $free) @checked($picked) style="accent-color: #154C9E">
                            <span><b style="font-weight: 600">{{ $h['time']->format('H:i') }}</b>@unless ($free)<br><span style="font-size: 12px">{{ $h['state'] }}</span>@endunless</span>
                        </label>
                    @endforeach
                </div>
                <div style="display: flex; gap: 8px; align-items: end">
                    <label class="fld" style="width: 160px"><span>How long</span>
                        <select class="inp" name="hours">@for ($i = 1; $i <= $facility->max_hours_per_booking; $i++)<option value="{{ $i }}" @selected(request('hours') == $i)>{{ $i }} hour{{ $i > 1 ? 's' : '' }}</option>@endfor</select></label>
                    <button class="btn" type="submit">Check this time</button>
                </div>
            </form>
        </x-panel>
        <div style="flex: 1 1 320px; max-width: 420px; display: flex; flex-direction: column; gap: 16px; min-width: 0">
            <x-panel title="Booking summary" :pad="true" flex="0 0 auto">
                @if ($checks)
                    <dl style="margin: 0; display: grid; grid-template-columns: auto 1fr; gap: 6px 14px">
                        <dt class="muted">Facility</dt><dd style="margin: 0">{{ $facility->name }}</dd>
                        <dt class="muted">Date</dt><dd style="margin: 0">{{ $start->format('l, j F') }}</dd>
                        <dt class="muted">Time</dt><dd style="margin: 0">{{ $start->format('H:i') }} to {{ $end->format('H:i') }}</dd>
                    </dl>
                    <ul style="list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 6px">
                        @foreach ($checks as $label => $ok)
                            <li style="display: flex; gap: 8px; color: {{ $ok ? '#116329' : '#A40E26' }}"><x-icon :name="$ok ? 'check' : 'x'" />{{ $label }}</li>
                        @endforeach
                    </ul>
                    @if (! in_array(false, $checks, true))
                        <form method="post" action="{{ route('facilities.book', $facility) }}">
                            @csrf <input type="hidden" name="date" value="{{ $start->toDateString() }}"><input type="hidden" name="start" value="{{ $start->format('H:i') }}"><input type="hidden" name="hours" value="{{ $start->diffInHours($end) }}">
                            <button class="btn btn-primary" type="submit" style="width: 100%; justify-content: center; height: 36px">Confirm booking</button>
                        </form>
                        <span class="muted" style="font-size: 13px">You will get a QR pass to show at the counter.</span>
                    @endif
                @else
                    <span class="muted">Pick a free start time and how long, then check it.</span>
                @endif
            </x-panel>
            @if ($equipment !== null)
                <x-panel title="Borrow equipment" flex="0 0 auto">
                    @if ($equipment === false)
                        <x-empty>The equipment service is not answering right now.</x-empty>
                    @else
                        @foreach ($equipment as $e)
                            <div style="padding: 10px 16px; border-bottom: 1px solid #EAEEF2; display: flex; justify-content: space-between"><span>{{ $e['name'] }}</span><span class="muted">{{ $e['availableQty'] }} available</span></div>
                        @endforeach
                        <x-slot:foot><a href="{{ route('loans.create') }}">Borrow after booking</a></x-slot:foot>
                    @endif
                </x-panel>
            @endif
        </div>
    </div>
@endsection
