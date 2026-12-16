{{--
    Shared page layout (all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
    Top bar, left menu and content area for signed-in pages.
--}}
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Overview') - Campus Hub</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @stack('head')
</head>
<body>
@php($me = auth()->user())
<header class="topbar">
    <button class="icon-btn menu-btn" type="button" aria-controls="main-nav" aria-expanded="false" aria-label="Menu" title="Menu"
        onclick="this.setAttribute('aria-expanded', document.body.classList.toggle('nav-open'))"><x-icon name="menu" size="18" /></button>
    <a class="brand" href="{{ route('home') }}">
        <span class="brand-mark"><x-icon name="building" /></span>
        <span class="brand-name">Campus Hub</span>
        <span class="brand-org">TAR UMT</span>
    </a>
    <form class="search" role="search" action="{{ route('search') }}" method="get">
        <x-icon name="search" />
        <input type="search" name="q" placeholder="Search facilities, clubs, events" aria-label="Search" maxlength="80" value="{{ request()->routeIs('search') ? request('q') : '' }}">
    </form>
    <div class="top-actions">
        @php($unreadNotices = $me->unreadNotifications()->count())
        <a class="icon-btn" href="{{ route('notifications.index') }}" aria-label="Notifications{{ $unreadNotices ? ', '.$unreadNotices.' unread' : '' }}" title="Notifications">
            <x-icon name="bell" size="18" />@if ($unreadNotices)<span class="bell-count">{{ $unreadNotices > 9 ? '9+' : $unreadNotices }}</span>@endif
        </a>
        <a class="avatar" href="{{ Route::has('profile.edit') ? route('profile.edit') : '#' }}" aria-label="Account: {{ $me->name }}">{{ $me->initials() }}</a>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button class="icon-btn" type="submit" aria-label="Sign out" title="Sign out"><x-icon name="logout" size="18" /></button>
        </form>
    </div>
</header>
<div class="shell">
    <nav class="sidenav nav" id="main-nav" aria-label="Main">
        @foreach (\App\Support\NavMenu::for($me) as $item)
            @if (isset($item['group']))
                <div class="nav-group">{{ $item['group'] }}</div>
            @elseif ($item['href'])
                <a href="{{ $item['href'] }}" @if ($item['active']) aria-current="page" @endif><x-icon :name="$item['icon']" size="18" />{{ $item['label'] }}</a>
            @else
                <a aria-disabled="true" title="Coming in a later module" style="color: #8C959F; cursor: default"><x-icon :name="$item['icon']" size="18" />{{ $item['label'] }}</a>
            @endif
        @endforeach
    </nav>
    <main class="content">
        @if (session('status'))
            <div class="note note-ok" role="status"><x-icon name="check" />{{ session('status') }}</div>
        @endif
        {{-- A form lists the fields whose errors it shows beside the field; any other error shows here. --}}
        @php($looseErrors = collect($errors->getMessages())->except(array_map('trim', explode(',', $__env->yieldContent('inline-errors'))))->flatten())
        @if ($looseErrors->isNotEmpty())
            <div class="note note-bad" role="alert"><x-icon name="alert" />{{ $looseErrors->first() }}</div>
        @endif
        @yield('content')
    </main>
</div>
@stack('scripts')
</body>
</html>
