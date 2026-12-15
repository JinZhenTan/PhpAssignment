{{--
    Module 2: Club Management
    Author: Ng Shao Kang (Member A)
    Committee approves or rejects join requests.
--}}
@extends('layouts.app')
@section('title', 'Join requests')
@section('content')
    @include('committee._head', ['title' => 'Join requests', 'sub' => 'The president or secretary decides. Approved students become members straight away.'])
    <x-panel>
        <div style="overflow-x: auto"><table class="tbl" style="min-width: 640px">
            <thead><tr><th>Student</th><th>Programme</th><th>Requested</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
            @forelse ($requests as $r)
                <tr>
                    <td><b style="font-weight: 600">{{ $r->student->user->name }}</b><br><span class="muted" style="font-size: 13px">{{ $r->student->student_no }}</span></td>
                    <td>{{ $r->student->programme }}, Year {{ $r->student->year_of_study }}</td>
                    <td>{{ $r->created_at->format('j M') }}</td>
                    <td style="text-align: right">
                        @if ($canDecide)
                            <form method="post" action="{{ route('committee.decide', $r) }}" style="display: flex; gap: 6px; justify-content: flex-end">
                                @csrf
                                <button class="btn btn-sm" name="decision" value="reject" type="submit">Reject</button>
                                <button class="btn btn-sm btn-primary" name="decision" value="approve" type="submit">Approve</button>
                            </form>
                        @else
                            <span class="muted" style="font-size: 13px">President or secretary decides</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4"><x-empty>No join requests waiting.</x-empty></td></tr>
            @endforelse
            </tbody>
        </table></div>
        <x-slot:foot><span class="muted">Rejected students can ask again after {{ $retry }} days.</span></x-slot:foot>
    </x-panel>
@endsection
