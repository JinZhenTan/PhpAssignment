{{--
    Module 1: User and Role Management
    Author: Ng Shao Kang (Member A)
    Student self-registration.
--}}
@extends('layouts.auth')
@section('title', 'Create a student account')
@section('content')
    <h1>Create a student account</h1>
    <form method="post" action="{{ url('/register') }}" style="display: flex; flex-direction: column; gap: 14px" novalidate>
        @csrf
        <label class="fld"><span>Full name</span>
            <input class="inp @error('name') is-invalid @enderror" name="name" value="{{ old('name') }}" placeholder="As on your student card" required>
            @error('name')<span class="err">{{ $message }}</span>@enderror
        </label>
        <div class="grid2" style="grid-template-columns: 1fr 1fr">
            <label class="fld"><span>Student ID</span>
                <input class="inp @error('student_no') is-invalid @enderror" name="student_no" value="{{ old('student_no') }}" placeholder="25WMR01234" required>
                @error('student_no')<span class="err">{{ $message }}</span>@enderror
            </label>
            <label class="fld"><span>Year</span>
                <select class="inp" name="year_of_study">
                    @foreach ([1, 2, 3, 4] as $y)<option value="{{ $y }}" @selected(old('year_of_study') == $y)>Year {{ $y }}</option>@endforeach
                </select>
            </label>
        </div>
        <label class="fld"><span>Student email</span>
            <input class="inp @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email') }}" placeholder="name@student.tarc.edu.my" required>
            @error('email')<span class="err">{{ $message }}</span>@else<small>Only TAR UMT student emails are accepted.</small>@enderror
        </label>
        <label class="fld"><span>Programme</span>
            <select class="inp" name="programme">
                @foreach ($programmes as $code => $label)<option value="{{ $code }}" @selected(old('programme') === $code)>{{ $label }}</option>@endforeach
            </select>
        </label>
        <label class="fld"><span>Password</span>
            <input class="inp @error('password') is-invalid @enderror" type="password" name="password" placeholder="At least 8 characters, letters and numbers" autocomplete="new-password" required>
            @error('password')<span class="err">{{ $message }}</span>@enderror
        </label>
        <label class="fld"><span>Confirm password</span>
            <input class="inp" type="password" name="password_confirmation" autocomplete="new-password" required>
        </label>
        <button class="btn btn-primary" type="submit" style="height: 36px; justify-content: center">Create account</button>
    </form>
    <span class="muted" style="font-size: 13px">Already registered? <a href="{{ route('login') }}">Sign in</a></span>
@endsection
