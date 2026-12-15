{{--
    Module 6: Event Registration, Attendance and Merit
    Author: Tang Jun Ping (Member C)
    The committee's list of who registered, who is waiting and who came, with a CSV download.
--}}
@extends('layouts.app')
@section('title', 'Attendees: '.$event->title)
@section('content')
    @php $counts = $list->countBy('status'); $came = $list->filter(fn ($r) => $r->attendance)->count(); @endphp
    <x-page-head :title="$event->title" :crumbs="['Event proposals' => route('proposals.index'), 'Attendees' => '#']"
                 :sub="$event->start_datetime->format('D j M Y, H:i').' at '.($event->venueBooking?->facility->name ?? 'no venue')">
        <x-slot:actions><a class="btn" href="{{ route('proposals.attendees', [$event, 'format' => 'csv']) }}"><x-icon name="download" />Download CSV</a></x-slot:actions>
    </x-page-head>
    <div class="tiles">
        <div class="panel tile"><span class="muted">Registered</span><b>{{ $counts['registered'] ?? 0 }} of {{ $event->quota }}</b></div>
        <div class="panel tile"><span class="muted">Waitlist</span><b>{{ $counts['waitlisted'] ?? 0 }}</b></div>
        <div class="panel tile"><span class="muted">Checked in</span><b>{{ $came }}</b></div>
        <div class="panel tile"><span class="muted">Cancelled</span><b>{{ $counts['cancelled'] ?? 0 }}</b></div>
    </div>
    <x-panel>
        <div style="overflow-x: auto"><table class="tbl" style="min-width: 680px">
            <thead><tr><th>Name</th><th>Student ID</th><th>Programme</th><th>Status</th><th>Registered</th><th>Checked in</th></tr></thead>
            <tbody>
            @forelse ($list as $r)
                <tr>
                    <td><b style="font-weight: 600">{{ $r->student->user->name }}</b></td>
                    <td class="muted">{{ $r->student->student_no }}</td>
                    <td>{{ $r->student->programme }}</td>
                    <td><x-status :value="$r->status" /></td>
                    <td>{{ $r->registered_at?->format('j M H:i') }}</td>
                    <td>{{ $r->attendance?->check_in_time?->format('j M H:i') ?? '' }}</td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty>Nobody has registered yet.</x-empty></td></tr>
            @endforelse
            </tbody>
        </table></div>
    </x-panel>
@endsection
