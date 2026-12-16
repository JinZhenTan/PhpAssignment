{{--
    Module 5: Event Proposal and Approval
    Author: Tang Jun Ping (Member C)
    Advisor or Student Affairs approves or rejects one proposal.
--}}
@extends('layouts.app')
@section('title', $event->title)
@section('content')
    <x-page-head :title="$event->title" :crumbs="[(auth()->user()->role === 'admin' ? 'Event approvals' : 'Proposals to review') => route(auth()->user()->role === 'admin' ? 'admin.events.index' : 'advisor.proposals'), $event->title => '#']"
        :sub="$event->club->name.', submitted '.$event->updated_at->format('j M')" />
    <div class="row">
        <x-panel title="Proposal" :pad="true">
            <p style="margin: 0; white-space: pre-line">{{ $event->description }}</p>
            <dl style="margin: 0; display: grid; grid-template-columns: auto 1fr; gap: 8px 16px">
                <dt class="muted">Date and time</dt><dd style="margin: 0">{{ $event->start_datetime->format('D j M Y, H:i') }} to {{ $event->end_datetime->format('H:i') }}</dd>
                <dt class="muted">Venue</dt><dd style="margin: 0">{{ $venue['facility']['name'] ?? 'Unknown' }}, {{ $venue['facility']['venue'] ?? '' }}</dd>
                <dt class="muted">Venue booking</dt><dd style="margin: 0">@if ($venue)<x-status :value="$venue['bookingStatus']" /> with Facilities @else Facilities service unavailable @endif</dd>
                <dt class="muted">Quota and budget</dt><dd style="margin: 0">{{ $event->quota }} students, RM {{ number_format($event->budget, 2) }}</dd>
                <dt class="muted">Merit</dt><dd style="margin: 0">{{ $event->merit_points }}, committee bonus {{ \App\Support\CampusSettings::rule('committee_bonus') }}</dd>
                <dt class="muted">Club record</dt><dd style="margin: 0">{{ $history }} {{ \Illuminate\Support\Str::plural('event', $history) }} completed this year</dd>
            </dl>
        </x-panel>
        <x-panel title="Your decision" flex="1 1 300px" :maxw="380">
            <form method="post" action="{{ route('proposals.decide', $event) }}" class="panel-body">@csrf
                <label class="fld"><span>Comment to the club</span><textarea class="inp" name="comment" rows="3" placeholder="Required when rejecting"></textarea>@error('comment')<span class="err">{{ $message }}</span>@enderror</label>
                <div style="display: flex; gap: 8px; justify-content: flex-end">
                    <button class="btn btn-danger" name="decision" value="reject" type="submit">Reject</button>
                    <button class="btn btn-primary" name="decision" value="approve" type="submit">Approve event</button></div>
                <span class="muted" style="font-size: 13px">Students can register once the venue is also approved.</span>
            </form>
        </x-panel>
    </div>
@endsection
