{{--
    Shared UI component (all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
--}}{{-- Status word to a coloured badge, one mapping for the whole app. --}}
@props(['value'])
@php
    $tone = match ($value) {
        'active', 'approved', 'confirmed', 'available', 'registered', 'returned', 'checked_in', 'resolved', 'completed', 'collected', 'good' => 'ok',
        'pending', 'requested', 'waitlisted', 'in_progress', 'under_maintenance', 'reserved', 'draft' => 'warn',
        'rejected', 'cancelled', 'no_show', 'overdue', 'damaged', 'lost', 'inactive', 'lifted', 'retired' => 'bad',
        'open', 'on_loan' => 'info',
        default => 'muted',
    };
    $label = match ($value) { 'on_loan' => 'On loan', 'checked_in' => 'Checked in', 'no_show' => 'No-show', 'under_maintenance' => 'Under maintenance', 'in_progress' => 'In progress', default => ucfirst(str_replace('_', ' ', $value)) };
@endphp
<span class="badge badge-{{ $tone }}">{{ $label }}</span>
