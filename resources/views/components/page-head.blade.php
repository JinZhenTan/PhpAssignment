{{--
    Shared UI component (all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
--}}@props(['title', 'sub' => null, 'crumbs' => []])
<div class="page-head">
    <div>
        @if ($crumbs)
            <nav class="crumbs" aria-label="Breadcrumb">
                @foreach ($crumbs as $label => $href)<a href="{{ $href }}">{{ $label }}</a>@if (! $loop->last) / @endif @endforeach
            </nav>
        @endif
        <h1>{{ $title }}</h1>
        @if ($sub)<p>{{ $sub }}</p>@endif
    </div>
    @isset($actions)<div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center">{{ $actions }}</div>@endisset
</div>
