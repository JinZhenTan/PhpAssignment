{{--
    Shared UI component (all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
--}}@props(['title' => null, 'flex' => '999 1 600px', 'maxw' => null, 'pad' => false])
<section {{ $attributes->merge(['class' => 'panel']) }} style="flex: {{ $flex }}; min-width: 0;@if ($maxw) max-width: {{ $maxw }}px;@endif overflow: hidden">
    @if ($title || isset($link))
        <div class="panel-head"><h2>{{ $title }}</h2>@isset($link){{ $link }}@endisset</div>
    @endif
    @isset($toolbar)<div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap; padding: 10px 16px; border-bottom: 1px solid #D9DEE4">{{ $toolbar }}</div>@endisset
    @if ($pad)<div class="panel-body">{{ $slot }}</div>@else{{ $slot }}@endif
    @isset($foot)<div class="panel-foot">{{ $foot }}</div>@endisset
</section>
