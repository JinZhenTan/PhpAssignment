{{--
    Error page 500 (shared by all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
--}}
@extends('errors.layout')
@section('code', '500')
@section('title', 'Something went wrong')
@section('message')The error has been logged for the team. Try again in a moment.@endsection
