{{--
    Module 2: Club Management
    Author: Ng Shao Kang (Member A)
    Committee view of the club's members.
--}}
@extends('layouts.app')
@section('title', 'Members')
@section('content')
    @include('committee._head', ['title' => 'Members', 'sub' => $members->total().' members, advised by '.($club->advisor?->user->name ?? 'nobody').'. You are '.$mine->position.'.'])
    @foreach (['member', 'reason'] as $field)@error($field)<x-note tone="bad">{{ $message }}</x-note>@enderror @endforeach
    @if ($pendingCount)<x-note>{{ $pendingCount }} {{ \Illuminate\Support\Str::plural('join request', $pendingCount) }} waiting. <a href="{{ route('committee.requests') }}">Review them</a>.</x-note>@endif
    <x-panel>
        <x-slot:toolbar>
            <form method="get" style="display: contents">
                <label class="search" style="background: #FFFFFF; max-width: 280px"><x-icon name="search" /><input type="search" name="q" value="{{ request('q') }}" placeholder="Find a member" aria-label="Find a member"></label>
                <select class="inp" name="position" style="width: auto" onchange="this.form.submit()" aria-label="Position">
                    <option value="">All positions</option><option value="committee" @selected(request('position') === 'committee')>Committee</option><option value="member" @selected(request('position') === 'member')>Member</option>
                </select>
            </form>
        </x-slot:toolbar>
        <div style="overflow-x: auto"><table class="tbl" style="min-width: 720px">
            <thead><tr><th>Name</th><th>Student ID</th><th>Programme</th><th>Position</th><th>Joined</th><th>Merit</th>@if ($canRemove)<th><span class="sr-only">Actions</span></th>@endif</tr></thead>
            <tbody>
            @foreach ($members as $m)
                <tr>
                    <td><b style="font-weight: 600">{{ $m->student->user->name }}</b> @if ($m->student->user->status === 'inactive')<x-badge>Graduated</x-badge>@endif</td>
                    <td class="muted">{{ $m->student->student_no }}</td>
                    <td>{{ $m->student->programme }}, Year {{ $m->student->year_of_study }}</td>
                    <td>@if ($m->position === 'member') Member @else <x-badge tone="info">{{ ucfirst($m->position) }}</x-badge> @endif</td>
                    <td>{{ $m->joined_at?->format('M Y') }}</td>
                    <td>{{ $m->merit }}</td>
                    @if ($canRemove)
                        <td style="text-align: right">
                            @if ($m->position === 'member')
                                <form method="post" action="{{ route('committee.remove', $m) }}" onsubmit="var r = prompt(@js('Why remove '.$m->student->user->name.' from the club? They will see this reason.')); if (! r) return false; this.reason.value = r;">
                                    @csrf<input type="hidden" name="reason"><button class="btn btn-sm" type="submit">Remove</button>
                                </form>
                            @endif
                        </td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table></div>
        <x-slot:foot><span class="muted">Position changes are made in Positions and handover, and logged.</span>{{ $members->links('partials.pager') }}</x-slot:foot>
    </x-panel>
@endsection
