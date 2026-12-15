{{--
    Module 8: Equipment Loan and Return
    Author: Ng Wei Hong (Member D)
    Loan counter: hand over and take back equipment.
--}}
@extends('layouts.app')
@section('title', 'Loan counter')
@section('content')
    <x-page-head title="Loan counter" :sub="\App\Support\CampusSettings::get('equipment_counter').'. Hand over after checking the loan code; record the condition on return.'">
        <x-slot:actions><x-cal-link :show="['loan']" label="Due-back calendar" /></x-slot:actions>
    </x-page-head>
    @error('loan')<x-note tone="bad">{{ $message }}</x-note>@enderror
    @error('note')<x-note tone="bad">{{ $message }}</x-note>@enderror
    <form method="get" style="display: flex; gap: 8px; max-width: 520px">
        <input class="inp" name="code" value="{{ $code }}" placeholder="Loan code (LN-12) or student ID" autofocus aria-label="Loan code or student ID">
        <button class="btn btn-primary" type="submit"><x-icon name="search" />Find</button>
        @if ($code !== '')<a class="btn" href="{{ route('loans.counter') }}">Clear</a>@endif
    </form>
    @if ($code === '')
        <div class="tabs" style="border-bottom: 1px solid #D9DEE4">
            <a href="{{ route('loans.counter') }}" @if ($tab === 'collect') aria-current="page" @endif>To collect <x-badge>{{ $counts['requested'] ?? 0 }}</x-badge></a>
            <a href="{{ route('loans.counter', ['tab' => 'out']) }}" @if ($tab === 'out') aria-current="page" @endif>On loan <x-badge>{{ $counts['collected'] ?? 0 }}</x-badge></a>
            <a href="{{ route('loans.counter', ['tab' => 'overdue']) }}" @if ($tab === 'overdue') aria-current="page" @endif>Overdue <x-badge tone="bad">{{ $counts['overdue'] ?? 0 }}</x-badge></a>
        </div>
    @endif
    <x-panel>
        <div style="overflow-x: auto"><table class="tbl" style="min-width: 860px">
            <thead><tr><th>Student</th><th>Loan</th><th>Items</th><th>Due back</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
            @forelse ($loans as $l)
                <tr>
                    <td><b style="font-weight: 600">{{ $l->student->user->name }}</b><br><span class="muted" style="font-size: 13px">{{ $l->student->student_no }}</span></td>
                    <td>LN-{{ $l->id }}<br><x-status :value="$l->status" /></td>
                    <td>
                        @foreach ($l->lines as $x)
                            <div style="display: flex; gap: 8px; align-items: center; padding: 3px 0; flex-wrap: wrap">
                                <span style="min-width: 190px">{{ $x->item ? $x->equipment->name.' '.$x->item->item_code : $x->quantity.' x '.$x->equipment->name }}</span>
                                @if ($x->return_condition)<x-status :value="$x->return_condition" />
                                @elseif ($x->item && in_array($l->status, ['collected', 'overdue']))
                                    <form method="post" action="{{ route('loans.receive', $x) }}" style="display: flex; gap: 4px">@csrf
                                        <select class="inp" name="condition" style="width: 110px; height: 28px" aria-label="Condition of {{ $x->item->item_code }}"><option value="good">Good</option><option value="damaged">Damaged</option><option value="lost">Lost</option></select>
                                        <input class="inp" name="note" placeholder="Notes" style="width: 130px; height: 28px" aria-label="Notes">
                                        <button class="btn btn-sm" type="submit">Record return</button></form>
                                @endif
                            </div>
                        @endforeach
                    </td>
                    <td>{{ $l->due_at->format('D j M H:i') }}@if ($l->status === 'overdue')<br><span class="err">{{ $l->due_at->diffForHumans(null, true) }} late</span>@endif</td>
                    <td style="text-align: right">@if ($l->status === 'requested')<form method="post" action="{{ route('loans.collect', $l) }}">@csrf<button class="btn btn-sm btn-primary" type="submit">Hand over</button></form>@endif</td>
                </tr>
            @empty
                <tr><td colspan="5"><x-empty>Nothing here.</x-empty></td></tr>
            @endforelse
            </tbody>
        </table></div>
        <x-slot:foot><span class="muted">Late, damaged or lost returns count toward a borrowing ban.</span></x-slot:foot>
    </x-panel>
@endsection
