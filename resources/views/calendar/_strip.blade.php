{{--
    Calendar (shared feature).
    Author: Tan Jin Zhen (Member B)
--}}{{-- Next seven days at a glance, used on every dashboard. Needs $week (entries grouped by Y-m-d). --}}
<x-panel title="Your next 7 days" flex="0 0 auto">
    <x-slot:link><a href="{{ route('calendar', ['view' => 'week']) }}">Open calendar</a></x-slot:link>
    <div class="strip">
        @for ($day = today(); $day->lte(today()->addDays(6)); $day->addDay())
            @php $list = $week->get($day->toDateString(), collect()); @endphp
            <div>
                <a @class(['d', 'today' => $day->isToday()]) href="{{ route('calendar', ['date' => $day->toDateString()]) }}">{{ $day->isToday() ? 'Today' : $day->format('D j M') }}</a>
                @forelse ($list->take(4) as $e)
                    <a @if ($e['href']) href="{{ $e['href'] }}" @endif @class(['chip', 'cancel' => in_array($e['status'], ['cancelled', 'rejected', 'no_show'], true)]) style="--c: {{ $e['color'] }}" title="{{ $e['title'] }}: {{ $e['sub'] }}">
                        @unless ($e['allDay'])<time>{{ $e['start']->format('H:i') }}</time>@endunless<span>{{ $e['title'] }}</span>
                    </a>
                @empty
                    <span class="muted" style="font-size: 12px">Free</span>
                @endforelse
                @if ($list->count() > 4)<a class="more" href="{{ route('calendar', ['date' => $day->toDateString()]) }}">{{ $list->count() - 4 }} more</a>@endif
            </div>
        @endfor
    </div>
</x-panel>
