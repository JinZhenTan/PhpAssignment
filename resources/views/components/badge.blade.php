{{--
    Shared UI component (all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
--}}@props(['tone' => 'muted'])
<span class="badge badge-{{ $tone }}">{{ $slot }}</span>
