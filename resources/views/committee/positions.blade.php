{{--
    Module 2: Club Management
    Author: Ng Shao Kang (Member A)
    Committee positions and the president's handover.
--}}
@extends('layouts.app')
@section('title', 'Positions and handover')
@section('inline-errors', 'membership_id,position')
@section('content')
    @include('committee._head', ['title' => 'Positions and handover', 'sub' => 'A club always has exactly one president. Hand over before you graduate.'])
    <div class="row">
        <x-panel title="Committee">
            <table class="tbl">
                <thead><tr><th>Position</th><th>Held by</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                @foreach (['president', 'secretary', 'treasurer'] as $pos)
                    @php $holder = $committee->firstWhere('position', $pos); @endphp
                    <tr>
                        <td><b style="font-weight: 600">{{ ucfirst($pos) }}</b></td>
                        <td>@if ($holder){{ $holder->student->user->name }} @if ($holder->id === $mine->id)<x-badge tone="info">You</x-badge>@endif @else<span class="muted">Vacant</span>@endif</td>
                        <td style="text-align: right">
                            @if ($isPresident && $pos !== 'president')
                                <div style="display: flex; gap: 6px; justify-content: flex-end; flex-wrap: wrap">
                                    <form method="post" action="{{ route('committee.position', '__ID__') }}" style="display: flex; gap: 6px" onsubmit="this.action = this.action.replace('__ID__', this.who.value)">
                                        @csrf <input type="hidden" name="position" value="{{ $pos }}">
                                        <select class="inp" name="who" style="width: 200px; height: 28px" aria-label="New {{ $pos }}">
                                            @foreach ($members->where('position', '!=', 'president') as $m)<option value="{{ $m->id }}" @selected($holder?->id === $m->id)>{{ $m->student->user->name }}</option>@endforeach
                                        </select>
                                        <button class="btn btn-sm" type="submit">{{ $holder ? 'Change' : 'Appoint' }}</button>
                                    </form>
                                    @if ($holder)
                                        <form method="post" action="{{ route('committee.position', $holder) }}" onsubmit="return confirm(@js('End '.$holder->student->user->name.' as '.$pos.'? They stay a member and the post becomes vacant.'))">
                                            @csrf <input type="hidden" name="position" value="member">
                                            <button class="btn btn-sm btn-danger" type="submit" aria-label="Vacate the {{ $pos }} post">Vacate</button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @error('position')<p class="err" role="alert" style="padding: 8px 16px; margin: 0">{{ $message }}</p>@enderror
            <x-slot:foot><span class="muted">The previous holder becomes an ordinary member. Changes are logged.</span></x-slot:foot>
        </x-panel>
        @if ($isPresident)
            <x-panel title="Hand over the presidency" flex="1 1 320px" :maxw="420">
                <form method="post" action="{{ route('committee.handover') }}" class="panel-body" onsubmit="return confirm('Hand over the presidency? You become an ordinary member.')">
                    @csrf
                    <label class="fld"><span>New president</span>
                        <select class="inp @error('membership_id') is-invalid @enderror" name="membership_id">
                            @foreach ($members->filter(fn ($m) => $m->student->user->status === 'active') as $m)<option value="{{ $m->id }}">{{ $m->student->user->name }}{{ $m->position !== 'member' ? ' ('.$m->position.')' : '' }}</option>@endforeach
                        </select>
                        @error('membership_id')<span class="err">{{ $message }}</span>@enderror</label>
                    <label class="fld"><span>Reason</span><select class="inp" name="reason"><option>Graduating</option><option>Stepping down</option><option>Other</option></select></label>
                    <span class="muted" style="font-size: 13px">You become an ordinary member. The advisor, {{ $club->advisor?->user->name ?? 'none' }}, can see the change.</span>
                    <button class="btn btn-primary" type="submit" style="align-self: flex-end">Hand over presidency</button>
                </form>
            </x-panel>
        @endif
    </div>
@endsection
