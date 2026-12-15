{{--
    Module 6: Event Registration, Attendance and Merit
    Author: Tang Jun Ping (Member C)
    Committee scans event tickets to record attendance.
--}}
@extends('layouts.app')
@section('title', 'Ticket scanner')
@section('content')
    <x-page-head title="Ticket scanner" :crumbs="[$club->name => route('committee.members'), 'Ticket scanner' => '#']" sub="Scan tickets at the door. Each scan records attendance and awards merit." />
    @error('code')<x-note tone="bad">{{ $message }}</x-note>@enderror
    @if ($events->isEmpty())
        <x-panel><x-empty>No approved {{ $club->name }} event today or tomorrow.</x-empty></x-panel>
    @else
        <div class="row">
            <x-panel :title="$event->title" :pad="true" :maxw="520">
                <form method="get" style="display: flex; gap: 8px; flex-wrap: wrap">
                    <select class="inp" name="event" style="width: auto" aria-label="Event" onchange="this.form.submit()">@foreach ($events as $e)<option value="{{ $e->id }}" @selected($e->id === $event->id)>{{ $e->title }}, {{ $e->start_datetime->format('D H:i') }}</option>@endforeach</select>
                    <input class="inp" name="code" value="{{ $code }}" placeholder="Scan or type the ticket code" autofocus aria-label="Ticket code" style="flex: 1; min-width: 180px">
                    <button class="btn btn-primary" type="submit"><x-icon name="scan" />Look up</button>
                </form>
                <span class="muted">Scanned {{ $scanned }} of {{ $registered }} so far.</span>
                @if ($code !== '' && ! $reg)
                    <x-note tone="bad">This ticket is not for {{ $event->title }}.</x-note>
                @elseif ($reg)
                    <div style="display: flex; gap: 12px; align-items: center">
                        <span class="avatar" style="width: 48px; height: 48px">{{ $reg->student->user->initials() }}</span>
                        <span><b style="font-weight: 600">{{ $reg->student->user->name }}</b><br><span class="muted">{{ $reg->student->student_no }}, {{ $reg->student->programme }} Year {{ $reg->student->year_of_study }}</span></span>
                        <span style="margin-left: auto">@if ($reg->attendance)<x-badge tone="ok">Scanned {{ $reg->attendance->check_in_time->format('H:i') }}</x-badge>@else<x-status :value="$reg->status" />@endif</span>
                    </div>
                    @if (! $reg->attendance && $reg->status === 'registered')
                        <span class="muted" style="font-size: 13px">Compare the name with the student's ID card before confirming.</span>
                        <form method="post" action="{{ route('attendance.mark', $reg) }}">@csrf<button class="btn btn-primary" type="submit" style="width: 100%; justify-content: center; height: 36px">Mark attended</button></form>
                    @endif
                @endif
            </x-panel>
        </div>
    @endif
@endsection
