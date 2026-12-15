{{--
    Module 2: Club Management
    Author: Ng Shao Kang (Member A)
    Student Affairs reviews applications to found a new club.
--}}
@extends('layouts.app')
@section('title', 'Club applications')
@section('content')
    <x-page-head title="Club applications" sub="Approving opens the club, makes the founder president and the founding members members." />
    @forelse ($apps as $club)
        @php $founder = $club->memberships->firstWhere('position', 'president'); @endphp
        <div class="row">
            <x-panel :title="$club->name" :pad="true">
                <span class="muted">Application from {{ $founder?->student->user->name }}, {{ $club->created_at->format('j M') }}</span>
                <p style="margin: 0">{{ $club->description }}</p>
                <dl style="margin: 0; display: grid; grid-template-columns: auto 1fr; gap: 8px 16px">
                    <dt class="muted">Proposed advisor</dt><dd style="margin: 0">{{ $club->advisor?->user->name ?? 'None' }}</dd>
                    <dt class="muted">Founder</dt><dd style="margin: 0">{{ $founder?->student->user->name }}, {{ $founder?->student->student_no }}, {{ isset($bans[$founder?->student_id]) ? 'has an active '.str_replace('_', ' ', $bans[$founder->student_id]) : 'no bans' }}</dd>
                    <dt class="muted">Founding members</dt><dd style="margin: 0">{{ $club->memberships->count() }} students: {{ $club->memberships->map(fn ($m) => $m->student->user->name)->join(', ') }}</dd>
                </dl>
            </x-panel>
            <x-panel title="Decision" flex="1 1 300px" :maxw="380">
                <form method="post" action="{{ route('club-applications.decide', $club) }}" class="panel-body">
                    @csrf
                    <label class="fld"><span>Comment</span><textarea class="inp" name="comment" rows="3" placeholder="Required when rejecting"></textarea>@error('comment')<span class="err">{{ $message }}</span>@enderror</label>
                    <div style="display: flex; gap: 8px; justify-content: flex-end">
                        <button class="btn btn-danger" name="decision" value="reject" type="submit">Reject</button>
                        <button class="btn btn-primary" name="decision" value="approve" type="submit">Approve club</button>
                    </div>
                </form>
            </x-panel>
        </div>
    @empty
        <x-panel><x-empty>No club applications waiting.</x-empty></x-panel>
    @endforelse
@endsection
