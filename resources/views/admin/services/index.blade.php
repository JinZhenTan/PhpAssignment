{{--
    Web services (shared by all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
    Traffic and health of the 11 IFA services, read from the services log.
--}}
@extends('layouts.app')
@section('title', 'Web services')
@section('content')
    <x-page-head title="Web services" sub="Calls between the modules go through these 11 REST services. Every call carries a requestID and is logged.">
        <x-slot:actions>
            <form method="post" action="{{ route('services.check') }}">@csrf<button class="btn btn-primary" type="submit"><x-icon name="refresh" />Check services now</button></form>
        </x-slot:actions>
    </x-page-head>
    <div class="tabs" style="border-bottom: 1px solid #D9DEE4">
        @foreach ([1 => 'Today', 7 => 'Last 7 days', 30 => 'Last 30 days'] as $d => $label)
            <a href="{{ route('services.index', ['days' => $d]) }}" @if ($days === $d) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </div>
    <div class="tiles">
        <div class="panel tile"><span class="muted">Calls</span><b>{{ number_format($total) }}</b></div>
        <div class="panel tile"><span class="muted">Answered S (success)</span><b>{{ number_format(collect($stats)->sum('S')) }}</b></div>
        <div class="panel tile"><span class="muted">Answered F (refused)</span><b>{{ number_format(collect($stats)->sum('F')) }}</b><small>Expected answers, such as a clash or a ban</small></div>
        <div class="panel tile"><span class="muted">Answered E (error)</span><b style="color: {{ $errorCount ? '#CF222E' : 'inherit' }}">{{ number_format($errorCount) }}</b><small>Service down or bad request</small></div>
    </div>

    <x-panel title="Services">
        <div style="overflow-x: auto"><table class="tbl" style="min-width: 980px">
            <thead><tr><th>Service</th><th>Request</th><th>Owner</th><th>Calls</th><th>S / F / E</th><th>Last call</th>@if ($checks)<th>Live check</th>@endif</tr></thead>
            <tbody>
            @foreach ($services as [$name, $method, $pattern, $owner, $doc])
                @php $s = $stats[$name]; @endphp
                <tr>
                    <td><b style="font-weight: 600">{{ $name }}</b></td>
                    <td style="white-space: nowrap"><code>{{ $method }} /api/v1/{{ $pattern }}</code></td>
                    <td style="white-space: nowrap">{{ $owner }}</td>
                    <td>{{ $s['total'] }}</td>
                    <td style="white-space: nowrap">{{ $s['S'] }} / {{ $s['F'] }} / <span @if ($s['E']) class="err" @endif>{{ $s['E'] }}</span></td>
                    <td style="white-space: nowrap">@if ($s['last']){{ \Illuminate\Support\Carbon::parse($s['last']['at'])->diffForHumans() }} <x-badge :tone="['S' => 'ok', 'F' => 'warn'][$s['last']['status']] ?? 'bad'">{{ $s['last']['status'] }}</x-badge>@else<span class="muted">Not called</span>@endif</td>
                    @if ($checks)
                        @php $c = $checks[$name]; @endphp
                        <td>@if ($c['status'] === '-')<span class="muted" title="{{ $c['message'] }}">Not run</span>@else<x-badge :tone="$c['status'] === 'S' ? 'ok' : 'bad'">{{ $c['status'] }}</x-badge> <span class="muted">{{ $c['ms'] }} ms</span>@endif</td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table></div>
        <x-slot:foot><span class="muted">createRestriction and createBooking change data, so the live check does not call them. The IFA documents are in docs/ifa.</span><span></span></x-slot:foot>
    </x-panel>

    <x-panel title="Recent calls">
        <x-slot:toolbar>
            <div class="seg" role="group" aria-label="Filter by answer">
                <a href="{{ route('services.index', ['days' => $days]) }}" @if (! $only) aria-current="true" @endif>All</a>
                @foreach (['S', 'F', 'E'] as $st)<a href="{{ route('services.index', ['days' => $days, 'only' => $st]) }}" @if ($only === $st) aria-current="true" @endif>{{ $st }}</a>@endforeach
            </div>
        </x-slot:toolbar>
        <div style="overflow-x: auto"><table class="tbl" style="min-width: 900px">
            <thead><tr><th>Time</th><th>Service</th><th>Request</th><th>Answer</th><th>requestID</th></tr></thead>
            <tbody>
            @forelse ($recent as $c)
                <tr>
                    <td style="white-space: nowrap">{{ $c['at'] }}</td>
                    <td>{{ $c['service'] }}</td>
                    <td><code>{{ $c['method'] }} {{ $c['path'] }}</code></td>
                    <td><x-badge :tone="['S' => 'ok', 'F' => 'warn'][$c['status']] ?? 'bad'">{{ $c['status'] }}</x-badge> <span class="muted">{{ \Illuminate\Support\Str::limit($c['message'], 70) }}</span></td>
                    <td class="muted" style="font-size: 12px">{{ $c['requestID'] }}</td>
                </tr>
            @empty
                <tr><td colspan="5"><x-empty>No calls in this period.</x-empty></td></tr>
            @endforelse
            </tbody>
        </table></div>
    </x-panel>
@endsection
