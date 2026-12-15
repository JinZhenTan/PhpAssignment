{{--
    Module 2: Club Management
    Author: Ng Shao Kang (Member A)
    A student applies to found a new club.
--}}
@extends('layouts.app')
@section('title', 'Start a new club')
@section('inline-errors', 'name,description,members')
@section('content')
    <x-page-head title="Start a new club" sub="Student Affairs reviews every application. If approved, you become the first president." :crumbs="['My clubs' => route('clubs.mine'), 'Start a new club' => '#']" />
    <ol style="display: flex; gap: 24px; flex-wrap: wrap; margin: 0; padding-left: 20px; color: #57606A">
        <li><b style="color: #1F2328; font-weight: 600">Fill in the application</b></li><li>Student Affairs review</li><li>Club opens, you are president</li>
    </ol>
    <form method="post" action="{{ route('clubs.store') }}" novalidate>
        @csrf
        <x-panel title="Application" :pad="true" :maxw="760">
            <label class="fld"><span>Club name</span>
                <input class="inp @error('name') is-invalid @enderror" name="name" value="{{ old('name') }}" maxlength="100" required>
                @error('name')<span class="err">{{ $message }}</span>@enderror</label>
            <label class="fld"><span>What the club will do</span>
                <textarea class="inp @error('description') is-invalid @enderror" name="description" rows="3" maxlength="1000" required>{{ old('description') }}</textarea>
                @error('description')<span class="err">{{ $message }}</span>@enderror</label>
            <label class="fld" style="max-width: 360px"><span>Proposed advisor</span>
                <select class="inp" name="advisor_id">@foreach ($advisors as $a)<option value="{{ $a->user_id }}" @selected(old('advisor_id') == $a->user_id)>{{ $a->user->name }}, {{ $a->department }}</option>@endforeach</select>
                <small>Must be a TAR UMT Penang staff member who has agreed to advise.</small></label>
            <label class="fld"><span>Founding members</span>
                <textarea class="inp @error('members') is-invalid @enderror" name="members" rows="3" placeholder="25WMR02655, 25WMR03011, ..." required>{{ old('members') }}</textarea>
                @error('members')<span class="err">{{ $message }}</span>@else<small>Student IDs of the other founders, separated by commas. At least {{ $min }} students, including you.</small>@enderror</label>
            <div style="display: flex; gap: 8px; justify-content: flex-end"><a class="btn" href="{{ route('clubs.mine') }}">Cancel</a><button class="btn btn-primary" type="submit">Submit to Student Affairs</button></div>
        </x-panel>
    </form>
@endsection
