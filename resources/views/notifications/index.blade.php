{{--
    Notifications (shared by all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
    Everything that changed for the signed-in user, newest first.
--}}
@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
    <x-page-head title="Notifications" sub="Changes to your bookings, events, clubs, loans and bans.">
        @if ($unread)
            <x-slot:actions>
                <form method="post" action="{{ route('notifications.read-all') }}">@csrf<button class="btn" type="submit"><x-icon name="check" />Mark all as read</button></form>
            </x-slot:actions>
        @endif
    </x-page-head>
    <div class="tabs" style="border-bottom: 1px solid #D9DEE4">
        <a href="{{ route('notifications.index') }}" @if (! $unreadOnly) aria-current="page" @endif>All</a>
        <a href="{{ route('notifications.index', ['tab' => 'unread']) }}" @if ($unreadOnly) aria-current="page" @endif>Unread <x-badge>{{ $unread }}</x-badge></a>
    </div>
    <x-panel>
        <ul class="notice-list">
            @forelse ($list as $n)
                <li class="notice {{ $n->read_at ? '' : 'is-unread' }}">
                    <span class="notice-dot tone-{{ $n->data['tone'] ?? 'info' }}" aria-hidden="true"></span>
                    <a class="notice-body" href="{{ route('notifications.open', $n->id) }}">
                        <b>{{ $n->data['title'] ?? 'Notice' }}</b>
                        <span>{{ $n->data['body'] ?? '' }}</span>
                    </a>
                    <time class="muted" datetime="{{ $n->created_at->toIso8601String() }}" title="{{ $n->created_at->format('j M Y H:i') }}">{{ $n->created_at->diffForHumans() }}</time>
                </li>
            @empty
                <li><x-empty>{{ $unreadOnly ? 'No unread notifications.' : 'No notifications yet. Changes to your bookings, events, clubs and loans will appear here.' }}</x-empty></li>
            @endforelse
        </ul>
        <x-slot:foot><span></span>{{ $list->links('partials.pager') }}</x-slot:foot>
    </x-panel>
@endsection
