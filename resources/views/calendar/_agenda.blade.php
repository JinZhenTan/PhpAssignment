{{--
    Calendar (shared feature).
    Author: Tan Jin Zhen (Member B)
    List of calendar entries, used by the list view and the day panel.
--}}<ul class="agenda">
    @foreach ($list as $e)
        <li>
            <span class="when">{{ $e['allDay'] ? 'All day' : $e['start']->format('H:i').($e['end'] ? ' to '.$e['end']->format('H:i') : '') }}</span>
            <span class="what" style="--c: {{ $e['color'] }}">
                <span style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap">
                    @if ($e['href'])<a href="{{ $e['href'] }}"><b>{{ $e['title'] }}</b></a>@else<b>{{ $e['title'] }}</b>@endif
                    @if ($e['status'])<x-badge :tone="$statusTone[$e['status']] ?? 'muted'">{{ str_replace('_', ' ', ucfirst($e['status'])) }}</x-badge>@endif
                </span>
                <small>{{ \App\Support\CalendarFeed::KINDS[$e['kind']][0] }}. {{ $e['sub'] }}</small>
            </span>
        </li>
    @endforeach
</ul>
