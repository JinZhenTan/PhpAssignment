{{--
    Module 2: Club Management
    Author: Ng Shao Kang (Member A)
    Student Affairs edits a club: advisor, status and details.
--}}
@extends('layouts.app')
@section('title', $club->name)
@section('content')
    <x-page-head :title="$club->name" :crumbs="['Clubs' => route('admin.clubs.index'), $club->name => '#']" sub="Changes are logged with your name." />
    <div class="row">
        <x-panel title="Club details" :pad="true">
            <form method="post" action="{{ route('admin.clubs.update', $club) }}" style="display: flex; flex-direction: column; gap: 14px">
                @csrf @method('put')
                <label class="fld"><span>Name</span><input class="inp" name="name" value="{{ old('name', $club->name) }}" required></label>
                <label class="fld"><span>Description</span><textarea class="inp" name="description" rows="3">{{ old('description', $club->description) }}</textarea></label>
                <div class="grid2">
                    <label class="fld"><span>Advisor</span><select class="inp" name="advisor_id">@foreach ($advisors as $a)<option value="{{ $a->user_id }}" @selected($club->advisor_id === $a->user_id)>{{ $a->user->name }}</option>@endforeach</select></label>
                    <label class="fld"><span>Status</span><select class="inp" name="status"><option value="approved">Active</option><option value="inactive" @selected($club->status === 'inactive')>Closed</option></select></label>
                </div>
                <button class="btn btn-primary" type="submit" style="align-self: flex-end">Save club</button>
            </form>
        </x-panel>
        <x-panel title="President" :pad="true" flex="1 1 300px" :maxw="400">
            <span>Current: <b style="font-weight: 600">{{ $president?->student->user->name ?? 'None' }}</b>
                @if ($president && $president->student->user->status !== 'active') <x-badge tone="warn">Graduated</x-badge>@endif</span>
            <form method="post" action="{{ route('admin.clubs.appoint', $club) }}" style="display: flex; flex-direction: column; gap: 14px">
                @csrf
                <label class="fld"><span>Appoint a new president</span><select class="inp" name="membership_id">@foreach ($members as $m)<option value="{{ $m->id }}">{{ $m->student->user->name }} ({{ $m->position }})</option>@endforeach</select>
                    <small>Use this only when the president left without handing over.</small></label>
                <button class="btn" type="submit" style="align-self: flex-end">Appoint president</button>
            </form>
        </x-panel>
    </div>
@endsection
