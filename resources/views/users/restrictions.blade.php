{{--
    Module 1: User and Role Management
    Author: Ng Shao Kang (Member A)
    Bans on students: create, view and lift.
--}}
@extends('layouts.app')
@section('title', 'Bans')
@section('content')
    <x-page-head title="Bans" sub="Bans are created automatically by the no-show and loan rules, or by you with a reason.">
        <x-slot:actions><x-cal-link :show="['ban']" label="Ban end dates" /></x-slot:actions>
    </x-page-head>
    <div class="tabs" style="border-bottom: 1px solid #D9DEE4">
        <a href="{{ route('restrictions.index') }}" @if (! $ended) aria-current="page" @endif>Active <span class="badge badge-muted" style="height: 18px">{{ $activeCount }}</span></a>
        <a href="{{ route('restrictions.index', ['tab' => 'ended']) }}" @if ($ended) aria-current="page" @endif>Ended</a>
    </div>
    <div class="row">
        <x-panel>
            <div style="overflow-x: auto"><table class="tbl" style="min-width: 560px">
                <thead><tr><th>Student</th><th>Ban</th><th>Dates</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                @forelse ($restrictions as $r)
                    <tr>
                        <td><b style="font-weight: 600">{{ $r->user->name }}</b><br><span class="muted" style="font-size: 13px">{{ $r->user->student?->student_no }}</span></td>
                        <td><b style="font-weight: 600">{{ $r->type === 'booking_ban' ? 'Booking ban' : 'Borrowing ban' }}</b><br><span class="muted" style="font-size: 13px">{{ $r->reason }}</span></td>
                        <td style="white-space: nowrap">{{ $r->start_date->format('j M') }} to {{ $r->end_date?->format('j M') ?? 'resolved' }} @if ($r->status === 'lifted')<br><x-status value="lifted" />@endif</td>
                        <td style="text-align: right">
                            @if (! $ended)
                                <form method="post" action="{{ route('restrictions.lift', $r) }}" style="display: flex; gap: 6px; justify-content: flex-end">
                                    @csrf <input class="inp" name="reason" placeholder="Reason to lift" required style="width: 130px; height: 28px" aria-label="Reason to lift">
                                    <button class="btn btn-sm" type="submit">Lift ban</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4"><x-empty>No {{ $ended ? 'ended' : 'active' }} bans.</x-empty></td></tr>
                @endforelse
                </tbody>
            </table></div>
            <x-slot:foot><span class="muted">Lifting a ban needs a reason and is logged.</span>{{ $restrictions->links('partials.pager') }}</x-slot:foot>
        </x-panel>
        <x-panel title="Add ban" flex="1 1 300px" :maxw="380">
            <form method="post" action="{{ route('restrictions.store') }}" class="panel-body" novalidate>
                @csrf
                <label class="fld"><span>Student</span><select class="inp" name="user_id">@foreach ($students as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></label>
                <label class="fld"><span>Type</span><select class="inp" name="type"><option value="booking_ban">Booking ban</option><option value="borrowing_ban">Borrowing ban</option></select></label>
                <label class="fld"><span>Days</span><input class="inp" type="number" name="days" value="7" min="1" max="180"></label>
                <label class="fld"><span>Reason</span><input class="inp" name="reason" required></label>
                <button class="btn btn-primary" type="submit" style="align-self: flex-end">Add ban</button>
            </form>
        </x-panel>
    </div>
@endsection
