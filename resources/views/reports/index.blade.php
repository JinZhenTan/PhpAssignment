{{--
    Reports (shared by all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
    Usage figures for a period, each table with a CSV download.
--}}
@extends('layouts.app')
@section('title', 'Reports')
@section('content')
    @php
        $titles = ['facilities' => 'Facility use and no-shows', 'events' => 'Events and attendance', 'equipment' => 'Equipment loans', 'faults' => 'Fault reports', 'clubs' => 'Clubs'];
        $empty = ['facilities' => 'No bookings in this period.', 'events' => 'No events in this period.', 'equipment' => 'No loans in this period.', 'faults' => 'No faults reported in this period.', 'clubs' => 'No approved clubs.'];
        $range = ['from' => $from->toDateString(), 'to' => $to->toDateString()];
        $f = $data['facilities'];
    @endphp
    <x-page-head title="Reports" :sub="$from->format('j M Y').' to '.$to->format('j M Y')" />
    <form method="get" class="panel" style="padding: 12px 16px; display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end">
        <label class="fld" style="margin: 0">From<input class="inp" type="date" name="from" value="{{ $range['from'] }}" required></label>
        <label class="fld" style="margin: 0">To<input class="inp" type="date" name="to" value="{{ $range['to'] }}" required></label>
        <button class="btn btn-primary" type="submit">Show</button>
        <span class="muted" style="font-size: 13px">Quick:
            <a href="{{ route('reports.index', ['from' => now()->subDays(6)->toDateString(), 'to' => now()->toDateString()]) }}">7 days</a>,
            <a href="{{ route('reports.index') }}">30 days</a>,
            <a href="{{ route('reports.index', ['from' => now()->startOfMonth()->toDateString(), 'to' => now()->toDateString()]) }}">this month</a>
        </span>
    </form>

    <div class="tiles">
        <div class="panel tile"><span class="muted">Student bookings</span><b>{{ $f->sum('Student bookings') }}</b><small>{{ $f->sum('Checked in') }} checked in</small></div>
        <div class="panel tile"><span class="muted">No-show rate</span><b>{{ ($f->sum('Checked in') + $f->sum('No-shows')) ? round($f->sum('No-shows') * 100 / ($f->sum('Checked in') + $f->sum('No-shows'))) : 0 }}%</b><small>{{ $f->sum('No-shows') }} no-shows</small></div>
        <div class="panel tile"><span class="muted">Equipment requests</span><b>{{ $data['equipment']->sum('Requests') }}</b><small>{{ $data['equipment']->sum('Damaged') + $data['equipment']->sum('Lost') }} damaged or lost</small></div>
        <div class="panel tile"><span class="muted">Faults reported</span><b>{{ $data['faults']->sum('Reported') }}</b><small>{{ $data['faults']->sum('Still open') }} still open</small></div>
        @if ($admin)
            <div class="panel tile"><span class="muted">Events</span><b>{{ $data['events']->count() }}</b><small>{{ $data['events']->sum('Attended') }} attendances</small></div>
        @endif
    </div>

    @foreach ($data as $key => $rows)
        <x-panel :title="$titles[$key]">
            <x-slot:link><a href="{{ route('reports.index', $range + ['export' => $key]) }}"><x-icon name="download" />CSV</a></x-slot:link>
            <div style="overflow-x: auto"><table class="tbl" style="min-width: 720px">
                @if ($rows->isEmpty())
                    <tbody><tr><td><x-empty>{{ $empty[$key] }}</x-empty></td></tr></tbody>
                @else
                    <thead><tr>@foreach (array_keys($rows->first()) as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
                    <tbody>
                    @foreach ($rows as $row)
                        <tr>@foreach ($row as $h => $v)
                            <td>@if (str_ends_with($h, '%') && $v !== '')<span style="display: flex; align-items: center; gap: 8px"><span class="bar" aria-hidden="true"><span style="width: {{ min(100, (int) $v) }}%"></span></span>{{ $v }}%</span>@else{{ $v }}@endif</td>
                        @endforeach</tr>
                    @endforeach
                    </tbody>
                @endif
            </table></div>
        </x-panel>
    @endforeach
@endsection
