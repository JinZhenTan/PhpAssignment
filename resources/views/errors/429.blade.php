{{--
    Error page 429 (shared by all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
--}}
@extends('errors.layout')
@section('code', '429')
@section('title', 'Too many tries')
@section('message')Wait a minute, then try again.@endsection
