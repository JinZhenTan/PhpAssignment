{{--
    Module 3: Facility Management and Fault Reporting
    Author: Tan Jin Zhen (Member B)
    Fault reports: start the repair, close the facility, mark fixed.
--}}
@extends('layouts.app')
@section('title', 'Fault reports')
@section('content')
    <x-page-head title="Fault reports" sub="Closing a facility cancels its future bookings; they do not count as no-shows.">
        <x-slot:actions><x-cal-link :show="['fault']" /></x-slot:actions>
    </x-page-head>
    <div class="tabs" style="border-bottom: 1px solid #D9DEE4">
        <a href="{{ route('faults.index') }}" @if (! $fixed) aria-current="page" @endif>Open <x-badge>{{ $openCount }}</x-badge></a>
        <a href="{{ route('faults.index', ['tab' => 'fixed']) }}" @if ($fixed) aria-current="page" @endif>Fixed</a>
    </div>
    <x-panel>
        <div style="overflow-x: auto"><table class="tbl" style="min-width: 860px">
            <thead><tr><th>Facility</th><th>Problem</th><th>Reported</th><th>Status</th><th>Facility status</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
            @forelse ($faults as $f)
                <tr>
                    <td><b style="font-weight: 600">{{ $f->facility->name }}</b><br><span class="muted" style="font-size: 13px">venue {{ $f->facility->location }}</span></td>
                    <td style="max-width: 280px">{{ $f->description }} @if ($f->priority === 'high')<x-badge tone="bad">High</x-badge>@endif</td>
                    <td>{{ $f->created_at->format('j M H:i') }}<br><span class="muted" style="font-size: 13px">{{ $f->reporter->name }}</span></td>
                    <td><x-status :value="$f->status" />@if ($f->assignee)<br><span class="muted" style="font-size: 13px">{{ $f->assignee->user->name }}</span>@endif</td>
                    <td><x-status :value="$f->facility->status" /></td>
                    <td style="text-align: right; white-space: nowrap">
                        @unless ($fixed)
                            @if ($f->facility->status === 'available')
                                <form method="post" action="{{ route('faults.close', $f) }}" style="display: inline" onsubmit="return confirm(@js('Close '.$f->facility->name.' and cancel its future bookings?'))">@csrf<button class="btn btn-sm btn-danger" type="submit">Close facility</button></form>
                            @endif
                            @if ($f->status === 'open')
                                <form method="post" action="{{ route('faults.start', $f) }}" style="display: inline">@csrf<button class="btn btn-sm" type="submit">Start repair</button></form>
                            @endif
                            <form method="post" action="{{ route('faults.resolve', $f) }}" style="display: inline">@csrf<button class="btn btn-sm btn-primary" type="submit">Mark fixed</button></form>
                        @else
                            <span class="muted" style="font-size: 13px">Fixed {{ $f->resolved_at?->format('j M') }}</span>
                        @endunless
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty>No {{ $fixed ? 'fixed' : 'open' }} fault reports.</x-empty></td></tr>
            @endforelse
            </tbody>
        </table></div>
        <x-slot:foot><span></span>{{ $faults->links('partials.pager') }}</x-slot:foot>
    </x-panel>
@endsection
