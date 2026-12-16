{{--
    Error pages (shared by all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
    One plain page for every error, with a way back, instead of a dead end.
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
    <a href="{{ url('/') }}" style="display: flex; align-items: center; gap: 10px; color: #1F2328">
        <span class="brand-mark" style="width: 32px; height: 32px"><x-icon name="building" size="18" /></span>
        <span style="font-size: 18px; font-weight: 600">Campus Hub</span>
        <span class="brand-org" style="font-size: 14px">TAR UMT Penang Branch</span>
    </a>
    <section class="panel auth-card" role="alert">
        <p class="muted" style="margin: 0; font-size: 13px">Error @yield('code')</p>
        <h1 style="margin: 0; font-size: 20px; font-weight: 600">@yield('title')</h1>
        <p style="margin: 0; line-height: 1.5">@yield('message')</p>
        <div style="display: flex; gap: 8px; flex-wrap: wrap">
            <a class="btn btn-primary" href="{{ url('/') }}">Go to overview</a>
            <a class="btn" href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}">Go back</a>
        </div>
    </section>
</div>
</body>
</html>
