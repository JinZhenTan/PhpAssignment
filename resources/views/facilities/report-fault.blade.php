{{--
    Module 3: Facility Management and Fault Reporting
    Author: Tan Jin Zhen (Member B)
    Anyone reports a fault in a facility.
--}}
@extends('layouts.app')
@section('title', 'Report a fault')
@section('inline-errors', 'description,facility_id')
@section('content')
    <x-page-head title="Report a fault" sub="Facilities Management sees your report straight away." />
    <div class="row">
        <x-panel title="New report" :maxw="640">
            <form method="post" action="{{ route('faults.store') }}" class="panel-body" novalidate>
                @csrf
                <label class="fld"><span>Facility</span>
                    <select class="inp @error('facility_id') is-invalid @enderror" name="facility_id">
                        @foreach ($facilities as $venue => $list)<optgroup label="{{ $venue }}">@foreach ($list as $f)<option value="{{ $f->id }}" @selected(old('facility_id', $preselect) == $f->id)>{{ $f->name }}</option>@endforeach</optgroup>@endforeach
                    </select>@error('facility_id')<span class="err">{{ $message }}</span>@enderror</label>
                <label class="fld"><span>What is wrong</span>
                    <textarea class="inp @error('description') is-invalid @enderror" name="description" rows="4" maxlength="1000" placeholder="Two lights above the right court are flickering.">{{ old('description') }}</textarea>
                    @error('description')<span class="err">{{ $message }}</span>@else<small>Say where it is and what you saw.</small>@enderror</label>
                <label class="fld" style="max-width: 220px"><span>How urgent</span>
                    <select class="inp" name="priority"><option value="low">Low, cosmetic</option><option value="medium" selected>Medium, still usable</option><option value="high">High, unsafe or unusable</option></select></label>
                <div style="display: flex; gap: 8px; justify-content: flex-end"><a class="btn" href="{{ route('facilities.map') }}">Cancel</a><button class="btn btn-primary" type="submit">Send report</button></div>
            </form>
        </x-panel>
        <x-panel title="Your reports" flex="1 1 300px" :maxw="420">
            @forelse ($mine as $r)
                <div style="padding: 10px 16px; border-bottom: 1px solid #EAEEF2; display: flex; justify-content: space-between; gap: 8px">
                    <span style="min-width: 0"><b style="font-weight: 600">{{ $r->facility->name }}</b><br><span class="muted" style="font-size: 13px">{{ \Illuminate\Support\Str::limit($r->description, 40) }}, {{ $r->created_at->format('j M') }}</span></span>
                    <x-status :value="$r->status" />
                </div>
            @empty
                <x-empty>You have not reported anything.</x-empty>
            @endforelse
        </x-panel>
    </div>
@endsection
