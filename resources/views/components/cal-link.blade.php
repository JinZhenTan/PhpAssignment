{{--
    Calendar (shared feature).
    Author: Tan Jin Zhen (Member B)
    Button that opens the calendar filtered to what the page is about.
--}}@props(['show' => [], 'view' => null, 'date' => null, 'facility' => null, 'label' => 'Calendar view'])
<a class="btn" href="{{ route('calendar', array_filter(['view' => $view, 'date' => $date, 'show' => $show ?: null, 'facility' => $facility])) }}"><x-icon name="cal" />{{ $label }}</a>
