{{--
    Module 1: User and Role Management
    Author: Ng Shao Kang (Member A)
    Set a new password from a reset link.
--}}
@extends('layouts.auth')
@section('title', 'Set a new password')
@section('content')
    <h1>Set a new password</h1>
    <form method="post" action="{{ route('password.update') }}" style="display: flex; flex-direction: column; gap: 16px" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label class="fld"><span>Email</span>
            <input class="inp @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="username" required>
            @error('email')<span class="err">{{ $message }}</span>@enderror
        </label>
        <label class="fld"><span>New password</span>
            <input class="inp @error('password') is-invalid @enderror" type="password" name="password" placeholder="At least 8 characters, letters and numbers" autocomplete="new-password" required>
            @error('password')<span class="err">{{ $message }}</span>@enderror
        </label>
        <label class="fld"><span>Confirm new password</span>
            <input class="inp" type="password" name="password_confirmation" autocomplete="new-password" required>
        </label>
        <button class="btn btn-primary" type="submit" style="height: 36px; justify-content: center">Save new password</button>
    </form>
@endsection
