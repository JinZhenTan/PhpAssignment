{{--
    Calendar (shared feature).
    Author: Tan Jin Zhen (Member B)
    Month, week and list views of everything dated that the user can see.
--}}
@extends('layouts.app')
@section('title', 'Calendar')
@php
    use App\Support\CalendarFeed;
    $q = fn (array $over = []) => route('calendar', array_filter(array_merge(['view' => $view, 'date' => $date->toDateString(), 'show' => $show ?: null, 'facility' => $facilityId], $over), fn ($v) => $v !== null));
    $heading = match ($view) {
        'week'  => $from->format('j M').' to '.$to->format('j M Y'),
        'list'  => $from->format('j M').' to '.$to->format('j M Y'),
        default => $date->format('F Y'),
    };
    $isCancelled = fn ($e) => in_array($e['status'], ['cancelled', 'rejected', 'no_show'], true);
    $statusTone = ['pending' => 'warn', 'waitlisted' => 'warn', 'draft' => 'muted', 'rejected' => 'bad', 'cancelled' => 'muted', 'no_show' => 'bad', 'overdue' => 'bad', 'requested' => 'info', 'collected' => 'info', 'checked_in' => 'ok', 'confirmed' => 'ok', 'registered' => 'ok', 'completed' => 'muted', 'open' => 'bad', 'in_progress' => 'warn'];
@endphp
@section('content')
    <x-page-head title="Calendar" :sub="'Everything with a date that concerns you: '.collect($kinds)->map(fn ($k) => strtolower(CalendarFeed::KINDS[$k][0]))->implode(', ').'.'">
        <x-slot:actions>
            <nav class="seg" aria-label="Calendar view">
                <a href="{{ $q(['view' => 'month']) }}" @if ($view === 'month') aria-current="page" @endif>Month</a>
                <a href="{{ $q(['view' => 'week']) }}" @if ($view === 'week') aria-current="page" @endif>Week</a>
                <a href="{{ $q(['view' => 'list']) }}" @if ($view === 'list') aria-current="page" @endif>Next 30 days</a>
            </nav>
            <a class="btn" href="{{ route('calendar.export') }}" title="Add your next 60 days to Outlook, Google or a phone calendar"><x-icon name="download" />Export .ics</a>
        </x-slot:actions>
    </x-page-head>

    <x-panel flex="0 0 auto">
        <x-slot:toolbar>
            <a class="btn btn-sm" href="{{ $q(['date' => $prev->toDateString()]) }}" aria-label="Previous"><x-icon name="back" /></a>
            <a class="btn btn-sm" href="{{ $q(['date' => today()->toDateString()]) }}">Today</a>
            <a class="btn btn-sm" href="{{ $q(['date' => $next->toDateString()]) }}" aria-label="Next"><span style="display: inline-flex; transform: rotate(180deg)"><x-icon name="back" /></span></a>
            <h2 style="margin: 0 8px; font-size: 16px; font-weight: 600">{{ $heading }}</h2>
            <form method="get" action="{{ route('calendar') }}" class="cal-filters" style="margin-left: auto">
                <input type="hidden" name="view" value="{{ $view }}">
                <input type="hidden" name="date" value="{{ $date->toDateString() }}">
                @foreach ($kinds as $k)
                    <label><input type="checkbox" name="show[]" value="{{ $k }}" @checked(! $show || in_array($k, $show, true)) onchange="this.form.submit()">
                        <span class="swatch" style="background: {{ CalendarFeed::KINDS[$k][1] }}"></span>{{ CalendarFeed::KINDS[$k][0] }}</label>
                @endforeach
                @if ($facilities->isNotEmpty())
                    <select class="inp" name="facility" style="width: auto; height: 28px; font-size: 13px" onchange="this.form.submit()" aria-label="Facility">
                        <option value="">{{ auth()->user()->role === 'student' ? 'My bookings only' : 'All facilities' }}</option>
                        @foreach ($facilities as $f)
                            <option value="{{ $f->id }}" @selected($facilityId === $f->id)>{{ $f->location }} {{ $f->name }}</option>
                        @endforeach
                    </select>
                @endif
                <noscript><button class="btn btn-sm" type="submit">Apply</button></noscript>
            </form>
        </x-slot:toolbar>

        @if ($facilityId && auth()->user()->role === 'student')
            <div class="note note-info" style="margin: 12px 16px 0"><x-icon name="help" />Showing when this facility is taken. Other people's bookings show as "Booked".</div>
        @endif

        @if ($view === 'month')
            <div class="cal-grid" role="grid" aria-label="{{ $heading }}">
                @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d)<div class="dow" role="columnheader">{{ $d }}</div>@endforeach
                @for ($day = $from->copy(); $day->lte($to); $day->addDay())
                    @php $list = $byDay->get($day->toDateString(), collect()); @endphp
                    <div role="gridcell" @class(['cal-day', 'out' => $day->month !== $date->month, 'today' => $day->isToday(), 'sel' => $day->isSameDay($date)])>
                        <a class="cal-num" href="{{ $q(['date' => $day->toDateString()]) }}" aria-label="{{ $day->format('l j F') }}, {{ $list->count() }} {{ Str::plural('item', $list->count()) }}">{{ $day->day }}</a>
                        @foreach ($list->take(3) as $e)
                            <a @if ($e['href']) href="{{ $e['href'] }}" @endif @class(['chip', 'cancel' => $isCancelled($e)]) style="--c: {{ $e['color'] }}" title="{{ $e['title'] }}: {{ $e['sub'] }}">
                                @unless ($e['allDay'])<time>{{ $e['start']->format('H:i') }}</time>@endunless<span>{{ $e['title'] }}</span>
                            </a>
                        @endforeach
                        @if ($list->count() > 3)<a class="more" href="{{ $q(['date' => $day->toDateString()]) }}">{{ $list->count() - 3 }} more</a>@endif
                    </div>
                @endfor
            </div>
        @elseif ($view === 'week')
            <div class="week-cols">
                @for ($day = $from->copy(); $day->lte($to); $day->addDay())
                    @php $list = $byDay->get($day->toDateString(), collect()); @endphp
                    <div class="week-col">
                        <div @class(['day-head', 'today' => $day->isToday()])><span>{{ $day->format('D j M') }}</span><span class="muted">{{ $list->count() ?: '' }}</span></div>
                        <div class="items">
                            @forelse ($list as $e)
                                <a @if ($e['href']) href="{{ $e['href'] }}" @endif class="wk-item" style="--c: {{ $e['color'] }}">
                                    <small>{{ $e['allDay'] ? 'All day' : $e['start']->format('H:i').($e['end'] ? ' to '.$e['end']->format('H:i') : '') }}</small>
                                    <b @if ($isCancelled($e)) style="text-decoration: line-through" @endif>{{ $e['title'] }}</b>
                                    @if ($e['status'])<span><x-badge :tone="$statusTone[$e['status']] ?? 'muted'">{{ str_replace('_', ' ', ucfirst($e['status'])) }}</x-badge></span>@endif
                                </a>
                            @empty
                                <span class="muted" style="font-size: 12px; padding: 4px">Free</span>
                            @endforelse
                        </div>
                    </div>
                @endfor
            </div>
        @else
            @forelse ($byDay as $day => $list)
                @php $d = \Carbon\Carbon::parse($day); @endphp
                <div @class(['day-head', 'today' => $d->isToday()])><span>{{ $d->isToday() ? 'Today, ' : ($d->isTomorrow() ? 'Tomorrow, ' : '') }}{{ $d->format('l j F') }}</span><span class="muted">{{ $list->count() }} {{ Str::plural('item', $list->count()) }}</span></div>
                @include('calendar._agenda', ['list' => $list])
            @empty
                <x-empty>Nothing in the next 30 days.</x-empty>
            @endforelse
        @endif
    </x-panel>

    @if ($view === 'month')
        <x-panel flex="0 0 auto" :title="$date->isToday() ? 'Today, '.$date->format('l j F') : $date->format('l j F Y')">
            <x-slot:link><span class="muted" style="font-size: 13px">Pick a day number above to see it here</span></x-slot:link>
            @if ($dayEntries->isEmpty())
                <x-empty>Nothing on this day.</x-empty>
            @else
                @include('calendar._agenda', ['list' => $dayEntries])
            @endif
        </x-panel>
    @endif
@endsection
