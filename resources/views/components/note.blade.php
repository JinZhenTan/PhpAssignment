@props(['tone' => 'info', 'icon' => 'alert'])
<div class="note note-{{ $tone }}"><x-icon :name="$icon" /><span>{{ $slot }}</span></div>
