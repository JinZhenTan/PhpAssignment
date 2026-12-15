{{--
    Module 2: Club Management
    Author: Ng Shao Kang (Member A)
    Student Affairs list of all clubs.
--}}
@extends('layouts.app')
@section('title', 'Clubs')
@section('content')
    <x-page-head title="Clubs" sub="Change a club's name or advisor on its request, appoint a president if nobody handed over, or close it." />
    <x-panel>
        <div style="overflow-x: auto"><table class="tbl" style="min-width: 760px">
            <thead><tr><th>Club</th><th>President</th><th>Advisor</th><th>Members</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
            @foreach ($clubs as $c)
                @php $p = $presidents[$c->id] ?? null; $needs = $c->status === 'approved' && (! $p || $p->student->user->status !== 'active'); @endphp
                <tr>
                    <td><b style="font-weight: 600">{{ $c->name }}</b><br><span class="muted" style="font-size: 13px">Since {{ $c->created_at->format('M Y') }}</span></td>
                    <td>{{ $p?->student->user->name ?? 'None' }}</td>
                    <td>{{ $c->advisor?->user->name ?? 'None' }}</td>
                    <td>{{ $c->members_count }}</td>
                    <td>@if ($needs)<x-badge tone="warn">Needs president</x-badge>@else<x-status :value="$c->status === 'approved' ? 'active' : 'inactive'" />@endif</td>
                    <td style="text-align: right"><a class="btn btn-sm {{ $needs ? 'btn-primary' : '' }}" href="{{ route('admin.clubs.edit', $c) }}">{{ $needs ? 'Appoint president' : 'Manage' }}</a></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    </x-panel>
@endsection
