{{--
    Module 6: Event Registration, Attendance and Merit
    Author: Tang Jun Ping (Member C)
    Browse upcoming events.
--}}
@extends('layouts.app')
@section('title', 'Events')
@section('content')
    <x-page-head title="Events" sub="Approved club events with a confirmed venue.">
        <x-slot:actions><x-cal-link :show="['ticket', 'event']" /></x-slot:actions>
    </x-page-head>
    <div class="tabs" style="border-bottom: 1px solid #D9DEE4">
        <a href="{{ route('events.index') }}" @if ($tab === 'open') aria-current="page" @endif>Open for registration</a>
        <a href="{{ route('events.index', ['tab' => 'registered']) }}" @if ($tab === 'registered') aria-current="page" @endif>Registered <x-badge>{{ $registeredCount }}</x-badge></a>
        <a href="{{ route('events.index', ['tab' => 'past']) }}" @if ($tab === 'past') aria-current="page" @endif>Past</a>
    </div>
    <form method="get" class="cal-filters" style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center">
        @if ($tab !== 'open')<input type="hidden" name="tab" value="{{ $tab }}">@endif
        <label class="search" style="background: #FFFFFF; max-width: 320px; flex: 1 1 220px"><x-icon name="search" /><input type="search" name="q" value="{{ $search }}" placeholder="Search events or clubs" aria-label="Search events or clubs" maxlength="100"></label>
        <select class="inp" name="category" aria-label="Category" style="width: auto" onchange="this.form.submit()">
            <option value="">All categories</option>
            @foreach ($categories as $value => $label)<option value="{{ $value }}" @selected($category === $value)>{{ $label }}</option>@endforeach
        </select>
        <button class="btn" type="submit">Search</button>
        @if ($search !== '' || $category)<a class="btn" href="{{ route('events.index', $tab !== 'open' ? ['tab' => $tab] : []) }}">Clear</a>@endif
    </form>
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 16px">
        @forelse ($events as $e)
            @php $r = $mine[$e->id] ?? null; $full = $e->taken >= $e->quota; @endphp
            <a href="{{ $r && $r->status !== 'cancelled' ? route('events.ticket', $r) : route('events.show', $e) }}" class="panel" style="text-decoration: none; color: inherit; padding: 16px; display: flex; flex-direction: column; gap: 8px">
                <span style="display: flex; justify-content: space-between; gap: 8px"><span class="muted" style="font-size: 13px">{{ $e->club->name }}, {{ ucfirst($e->category) }}</span>
                    @if ($r && $r->status !== 'cancelled')<x-status :value="$r->status" />@elseif ($e->status === 'completed')<x-badge>Held</x-badge>@else<x-badge :tone="$full ? 'warn' : 'ok'">{{ $full ? 'Waitlist' : 'Open' }}</x-badge>@endif</span>
                <b style="font-size: 16px; font-weight: 600">{{ $e->title }}</b>
                <span>{{ $e->start_datetime->format('D j M, H:i') }} to {{ $e->end_datetime->format('H:i') }}</span>
                <span class="muted">{{ $e->venueBooking?->facility->name }}, venue {{ $e->venueBooking?->facility->location }}</span>
                <span class="muted" style="font-size: 13px">{{ $e->taken }} of {{ $e->quota }} places{{ $e->waiting ? ', '.$e->waiting.' waiting' : '' }}. {{ $e->merit_points }} merit</span>
            </a>
        @empty
            <x-panel><x-empty>{{ $search !== '' || $category ? 'No events match your search.' : 'No events here yet.' }}</x-empty></x-panel>
        @endforelse
    </div>
@endsection
