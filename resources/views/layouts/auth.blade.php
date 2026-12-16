{{--
    Shared page layout (all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
    Layout for the sign-in, register and password pages.
--}}
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - Campus Hub</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
<div class="auth">
    <div style="display: flex; align-items: center; gap: 10px">
        <span class="brand-mark" style="width: 32px; height: 32px"><x-icon name="building" size="18" /></span>
        <span style="font-size: 18px; font-weight: 600">Campus Hub</span>
        <span class="brand-org" style="font-size: 14px">TAR UMT Penang Branch</span>
    </div>
    <section class="panel auth-card">
        @if (session('status'))<div class="note note-ok" role="status">{{ session('status') }}</div>@endif
        @error('session')<div class="note note-warn" role="alert">{{ $message }}</div>@enderror
        @yield('content')
    </section>
    <p class="muted" style="margin: 0; font-size: 13px">Clubs, events, facilities and equipment for students and staff.</p>
</div>
</body>
</html>
