{{--
    Module 2: Club Management
    Author: Ng Shao Kang (Member A)
    Page heading shared by the committee pages.
--}}<x-page-head :title="$title" :crumbs="[$club->name => route('committee.members'), $title => '#']" :sub="$sub" />
<div class="tabs" style="border-bottom: 1px solid #D9DEE4">
    <a href="{{ route('committee.members') }}" @if (request()->routeIs('committee.members')) aria-current="page" @endif>Members</a>
    <a href="{{ route('committee.requests') }}" @if (request()->routeIs('committee.requests')) aria-current="page" @endif>Join requests</a>
    <a href="{{ route('committee.positions') }}" @if (request()->routeIs('committee.positions')) aria-current="page" @endif>Positions and handover</a>
</div>
