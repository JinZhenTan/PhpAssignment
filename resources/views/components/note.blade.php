{{--
    Shared UI component (all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
--}}@props(['tone' => 'info', 'icon' => 'alert'])
<div class="note note-{{ $tone }}"><x-icon :name="$icon" /><span>{{ $slot }}</span></div>
