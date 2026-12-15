{{--
    Module 3: Facility Management and Fault Reporting
    Author: Tan Jin Zhen (Member B)
    Official Penang campus map with the numbered venues.
--}}
@extends('layouts.app')
@section('title', 'Campus map')
@section('content')
    <x-page-head title="Campus map and booking" sub="Choose a numbered venue to see its bookable spaces. Blue numbers have spaces you can book.">
        <x-slot:actions><a class="btn" href="{{ route('bookings.mine') }}"><x-icon name="cal" />My bookings</a></x-slot:actions>
    </x-page-head>
    <div class="row">
        <x-panel flex="999 1 560px">
            <div style="position: relative; width: 100%; max-width: 900px; margin: 0 auto; aspect-ratio: 1280 / 1012">
                <img src="{{ asset('images/campus-map.png') }}" alt="Map of TAR UMT Penang Branch with 14 numbered venues" style="width: 100%; height: 100%; display: block">
                @foreach ($venues as $num => $v)
                    @php $has = $facilities->has((string) $num); $on = (string) $selected === (string) $num; @endphp
                    <a href="{{ route('facilities.map', ['venue' => $num]) }}" title="{{ $v['name'] }}" aria-label="Venue {{ $num }}, {{ $v['name'] }}{{ $has ? ', has bookable spaces' : '' }}"
                       style="position: absolute; left: {{ $v['left'] }}%; top: {{ $v['top'] }}%; transform: translate(-50%, -50%); width: 30px; height: 30px; border-radius: 50%; display: grid; place-items: center; font-weight: 700; font-size: 13px; text-decoration: none; border: 2px solid #FFFFFF; box-shadow: 0 1px 4px rgba(0,0,0,.35);
                       background: {{ $on ? '#0F3C80' : ($has ? '#154C9E' : '#8C959F') }}; color: #FFFFFF; outline: {{ $on ? '3px solid #F2C94C' : 'none' }}">{{ $num }}</a>
                @endforeach
            </div>
        </x-panel>
        <x-panel :title="$venues[$selected]['name'] ?? 'Venue '.$selected" flex="1 1 320px" :maxw="420">
            @forelse ($facilities->get((string) $selected, collect()) as $f)
                <div style="padding: 12px 16px; border-bottom: 1px solid #EAEEF2; display: flex; gap: 10px; align-items: center">
                    <span style="flex: 1; min-width: 0"><b style="font-weight: 600">{{ $f->name }}</b><br>
                        <span class="muted" style="font-size: 13px">{{ $f->typeLabel() }}, {{ substr($f->open_time, 0, 5) }} to {{ substr($f->close_time, 0, 5) }}@if ($f->parent), inside {{ $f->parent->name }}@endif</span></span>
                    @if ($f->status !== 'available')<x-status :value="$f->status" />
                    @elseif ($f->bookable_by === 'club')<x-badge>Clubs only</x-badge>
                    @else<a class="btn btn-sm btn-primary" href="{{ route('facilities.slot', $f) }}">Check times</a>@endif
                </div>
            @empty
                <x-empty>No bookable spaces here. Offices, classrooms and the canteen are not booked through Campus Hub.</x-empty>
            @endforelse
            <x-slot:foot><a href="{{ route('faults.create') }}">Report a fault here</a></x-slot:foot>
        </x-panel>
    </div>
@endsection
