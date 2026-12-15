{{--
    Module 1: User and Role Management
    Author: Ng Shao Kang (Member A)
    Sign-in page.
--}}
@extends('layouts.auth')
@section('title', 'Sign in')
@section('content')
    <h1>Sign in</h1>
    <form method="post" action="{{ url('/login') }}" style="display: flex; flex-direction: column; gap: 16px" novalidate>
        @csrf
        <label class="fld"><span>Email</span>
            <input class="inp @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email') }}" placeholder="you@student.tarc.edu.my" autocomplete="username" required autofocus>
            @error('email')<span class="err">{{ $message }}</span>@enderror
        </label>
        <label class="fld"><span style="display: flex; justify-content: space-between">Password <a href="{{ route('password.request') }}" style="font-weight: 400">Forgot password?</a></span>
            <input class="inp" type="password" name="password" autocomplete="current-password" required>
        </label>
        <label style="display: flex; gap: 8px; align-items: center"><input type="checkbox" name="remember" value="1" style="accent-color: #154C9E">Keep me signed in</label>
        <button class="btn btn-primary" type="submit" style="height: 36px; justify-content: center">Sign in</button>
    </form>
    <span class="muted" style="font-size: 13px">New student? <a href="{{ route('register') }}">Create an account</a>. Staff accounts are created by Student Affairs.</span>
@endsection
