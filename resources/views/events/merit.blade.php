{{--
    Module 6: Event Registration, Attendance and Merit
    Author: Tang Jun Ping (Member C)
    A student's merit record.
--}}
@extends('layouts.app')
@section('title', 'Merit record')
@section('content')
    <x-page-head title="Merit record" sub="Merit is given only when your attendance is scanned at an event." />
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px">
        <x-panel :pad="true" flex="1"><span class="muted">Total merit</span><b style="font-size: 28px; font-weight: 600">{{ $total }}</b><span class="muted" style="font-size: 13px">This semester: {{ $semester }}</span></x-panel>
        <x-panel :pad="true" flex="1"><span class="muted">Events attended</span><b style="font-size: 28px; font-weight: 600">{{ $records->count() }}</b><span class="muted" style="font-size: 13px">{{ $records->last() ? 'Since '.$records->last()->awarded_at->format('M Y') : 'None yet' }}</span></x-panel>
        <x-panel :pad="true" flex="1"><span class="muted">Committee bonus</span><b style="font-size: 28px; font-weight: 600">{{ $bonus }}</b><span class="muted" style="font-size: 13px">For committee members at their own club's events</span></x-panel>
    </div>
    <x-panel title="History">
        <div style="overflow-x: auto"><table class="tbl" style="min-width: 600px">
            <thead><tr><th>Date</th><th>Event</th><th>Club</th><th>Role</th><th style="text-align: right">Merit</th></tr></thead>
            <tbody>
            @forelse ($records as $r)
                @php $e = $r->attendance->registration->event; @endphp
                <tr><td>{{ $r->awarded_at->format('j M Y') }}</td><td>{{ $e->title }}</td><td>{{ $e->club->name }}</td>
                    <td>{{ $r->points > $e->merit_points ? 'Committee' : 'Participant' }}</td><td style="text-align: right; font-weight: 600">+{{ $r->points }}</td></tr>
            @empty
                <tr><td colspan="5"><x-empty>No merit yet. <a href="{{ route('events.index') }}">Find an event</a>.</x-empty></td></tr>
            @endforelse
            </tbody>
        </table></div>
    </x-panel>
@endsection
