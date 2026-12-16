{{--
    Search results (shared by all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
    Results from the top-bar search, grouped by what they are.
--}}
@extends('layouts.app')
@section('title', $term === '' ? 'Search' : 'Search: '.$term)
@section('content')
    @php($sub = $term === '' ? 'Type at least 2 characters in the search box at the top.' : ($groups ? 'Results for "'.$term.'".' : null))
    <x-page-head title="Search" :sub="$sub" />
    @if ($term !== '' && mb_strlen($term) < 2)
        <x-panel><x-empty>Type at least 2 characters to search.</x-empty></x-panel>
    @elseif ($term !== '' && ! $groups)
        <x-panel><x-empty>Nothing matches "{{ $term }}". Check the spelling or try a shorter word, such as part of a name.</x-empty></x-panel>
    @endif
    @foreach ($groups as $name => $rows)
        <x-panel :title="$name" style="margin-bottom: 16px">
            <ul class="search-list">
                @foreach ($rows as $row)
                    <li>
                        <a href="{{ $row['url'] }}"><b>{{ $row['title'] }}</b><span class="muted">{{ $row['meta'] }}</span></a>
                        @if ($row['tag'])
                            <x-status :value="$row['tag']" />
                        @endif
                    </li>
                @endforeach
            </ul>
            @if (count($rows) === 8)
                <div class="panel-foot"><span class="muted">Showing the first 8. Type more of the name to narrow it down.</span></div>
            @endif
        </x-panel>
    @endforeach
@endsection
