{{--
    Module 5: Event Proposal and Approval
    Author: Tang Jun Ping (Member C)
    Proposals waiting for the advisor or Student Affairs.
--}}
@extends('layouts.app')
@section('title', $admin ? 'Event approvals' : 'Proposals to review')
@section('content')
    <x-page-head :title="$admin ? 'Event approvals' : 'Proposals to review'" :sub="$admin ? 'Usually the club advisor decides. You can decide when the advisor is away.' : 'Proposals from the clubs you advise.'">
        <x-slot:actions><x-cal-link :show="['club', 'event']" /></x-slot:actions>
    </x-page-head>
    <x-panel>
        <div style="overflow-x: auto"><table class="tbl" style="min-width: 720px">
            <thead><tr><th>Event</th><th>Club</th><th>Date</th><th>Advisor</th><th>Waiting</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
            @forelse ($events as $e)
                <tr><td><b style="font-weight: 600">{{ $e->title }}</b><br><span class="muted" style="font-size: 13px">Quota {{ $e->quota }}</span></td>
                    <td>{{ $e->club->name }}</td><td>{{ $e->start_datetime->format('D j M') }}</td><td>{{ $e->club->advisor?->user->name }}</td>
                    <td>{{ $e->updated_at->diffForHumans(null, true) }}</td>
                    <td style="text-align: right"><a class="btn btn-sm btn-primary" href="{{ route('proposals.review', $e) }}">Review</a></td></tr>
            @empty
                <tr><td colspan="6"><x-empty>No proposals waiting.</x-empty></td></tr>
            @endforelse
            </tbody>
        </table></div>
    </x-panel>
@endsection
