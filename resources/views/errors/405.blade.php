{{--
    Error page 405 (shared by all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
--}}
@extends('errors.layout')
@section('code', '405')
@section('title', 'That link does not work this way')
@section('message')Open the page from the menu instead of typing or reusing the address.@endsection
