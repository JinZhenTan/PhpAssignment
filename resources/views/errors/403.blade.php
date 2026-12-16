{{--
    Error page 403 (shared by all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
--}}
@extends('errors.layout')
@section('code', '403')
@section('title', 'You cannot open this page')
@section('message'){{ $exception->getMessage() ?: 'Your account does not have access to this page.' }} If you think it should, ask Student Affairs.@endsection
