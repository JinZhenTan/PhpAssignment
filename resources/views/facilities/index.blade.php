{{--
    Module 3: Facility Management and Fault Reporting
    Author: Tan Jin Zhen (Member B)
    List of facilities.
--}}
@extends('layouts.app')
@section('title', 'Facilities')
@section('content')
    <x-page-head title="Facilities" sub="Every bookable space on campus. New facilities appear on the campus map straight away.">
        <x-slot:actions><x-cal-link :show="['booking']" view="week" label="Bookings calendar" /><a class="btn btn-primary" href="{{ route('facilities.create') }}"><x-icon name="plus" />Add facility</a></x-slot:actions>
    </x-page-head>
    <x-panel>
        <x-slot:toolbar>
            <form method="get" style="display: contents">
                <select class="inp" name="venue" style="width: auto" onchange="this.form.submit()" aria-label="Venue"><option value="">All venues</option>
                    @foreach ($venues as $n => $v)<option value="{{ $n }}" @selected(request('venue') == $n)>{{ $v['short'] }} ({{ $n }})</option>@endforeach</select>
                <select class="inp" name="status" style="width: auto" onchange="this.form.submit()" aria-label="Status"><option value="">All statuses</option>
                    @foreach (['available' => 'Available', 'under_maintenance' => 'Under maintenance', 'inactive' => 'Retired'] as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select>
                <span class="muted" style="margin-left: auto; font-size: 13px">{{ $facilities->count() }} facilities</span>
            </form>
        </x-slot:toolbar>
        <div style="overflow-x: auto"><table class="tbl" style="min-width: 820px">
            <thead><tr><th>Facility</th><th>Type</th><th>Venue</th><th>Inside</th><th>Who can book</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
            @foreach ($facilities as $f)
                <tr>
                    <td><b style="font-weight: 600">{{ $f->name }}</b><br><span class="muted" style="font-size: 13px">{{ $f->bookable_by === 'club' ? 'Capacity '.$f->capacity : 'Up to '.$f->max_hours_per_booking.' hours' }}</span></td>
                    <td>{{ $f->typeLabel() }}</td>
                    <td>{{ $venues[$f->location]['short'] ?? $f->location }} ({{ $f->location }})</td>
                    <td>{{ $f->parent?->name ?? 'None' }}</td>
                    <td>{{ ['student' => 'Students', 'club' => 'Clubs, with approval', 'both' => 'Students and clubs'][$f->bookable_by] }}</td>
                    <td>@if ($f->status === 'inactive')<x-badge>Retired</x-badge>@else<x-status :value="$f->status" />@endif</td>
                    <td style="text-align: right"><a class="btn btn-sm" href="{{ route('facilities.edit', $f) }}">Edit</a></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    </x-panel>
@endsection
