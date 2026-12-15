{{--
    Module 1: User and Role Management
    Author: Ng Shao Kang (Member A)
    Forgot password: asks for the email to send a reset link to.
--}}
@extends('layouts.auth')
@section('title', 'Forgot password')
@section('content')
    <h1>Forgot password</h1>
    <p class="muted" style="margin: 0">Enter your TAR UMT email. We send a link to set a new password.</p>
    <form method="post" action="{{ route('password.email') }}" style="display: flex; flex-direction: column; gap: 16px" novalidate>
        @csrf
        <label class="fld"><span>Email</span>
            <input class="inp @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
            @error('email')<span class="err">{{ $message }}</span>@enderror
        </label>
        <button class="btn btn-primary" type="submit" style="height: 36px; justify-content: center">Send reset link</button>
    </form>
    <span class="muted" style="font-size: 13px"><a href="{{ route('login') }}">Back to sign in</a></span>
@endsection
