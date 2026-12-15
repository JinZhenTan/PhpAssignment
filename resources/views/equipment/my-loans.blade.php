{{--
    Module 8: Equipment Loan and Return
    Author: Ng Wei Hong (Member D)
    A student's current and past loans.
--}}
@extends('layouts.app')
@section('title', 'My loans')
@section('content')
    <x-page-head title="My loans" sub="Show the loan code at the counter to collect.">
        <x-slot:actions><x-cal-link :show="['loan']" /><a class="btn btn-primary" href="{{ route('loans.create') }}"><x-icon name="plus" />Borrow equipment</a></x-slot:actions>
    </x-page-head>
    @error('loan')<x-note tone="bad">{{ $message }}</x-note>@enderror
    <div class="tabs" style="border-bottom: 1px solid #D9DEE4">
        <a href="{{ route('loans.mine') }}" @if (! $history) aria-current="page" @endif>Current <x-badge>{{ $currentCount }}</x-badge></a>
        <a href="{{ route('loans.mine', ['tab' => 'history']) }}" @if ($history) aria-current="page" @endif>History</a>
    </div>
    <div class="row">
        <x-panel>
            <div style="overflow-x: auto"><table class="tbl" style="min-width: 640px">
                <thead><tr><th>Loan code</th><th>Items</th><th>Collected</th><th>Due back</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                @forelse ($loans as $l)
                    <tr>
                        <td><b style="font-weight: 600; font-size: 15px">LN-{{ $l->id }}</b>@if ($l->booking)<br><span class="muted" style="font-size: 13px">{{ $l->booking->facility->name }}</span>@endif</td>
                        <td>{{ $l->lines->map(fn ($x) => $x->item ? $x->equipment->name.' '.$x->item->item_code : $x->quantity.' x '.$x->equipment->name)->join(', ') }}</td>
                        <td>{{ $l->collected_at?->format('D j M H:i') ?? 'Not yet' }}</td>
                        <td>{{ $l->due_at->format('D j M H:i') }}</td>
                        <td><x-status :value="$l->status" /></td>
                        <td style="text-align: right">@if ($l->status === 'requested')<form method="post" action="{{ route('loans.cancel', $l) }}">@csrf<button class="btn btn-sm" type="submit">Cancel</button></form>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty>No {{ $history ? 'past' : 'current' }} loans.</x-empty></td></tr>
                @endforelse
                </tbody>
            </table></div>
            <x-slot:foot><span></span>{{ $loans->links('partials.pager') }}</x-slot:foot>
        </x-panel>
        <x-panel title="Your record" :pad="true" flex="1 1 260px" :maxw="340">
            <dl style="margin: 0; display: grid; grid-template-columns: auto 1fr; gap: 8px 14px">
                <dt class="muted">Late or damaged returns</dt><dd style="margin: 0">{{ $incidents }} of {{ \App\Support\CampusSettings::rule('loan_incident_limit') }}</dd>
                <dt class="muted">Borrowing</dt><dd style="margin: 0">@if ($block)<x-badge tone="bad">Stopped</x-badge>@else<x-badge tone="ok">Allowed</x-badge>@endif</dd>
            </dl>
            <span class="muted" style="font-size: 13px">{{ \App\Support\CampusSettings::rule('loan_incident_limit') }} late or damaged returns within {{ \App\Support\CampusSettings::rule('noshow_period_days') }} days stop borrowing for {{ \App\Support\CampusSettings::rule('borrowing_ban_days') }} days.</span>
        </x-panel>
    </div>
@endsection
