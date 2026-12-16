{{--
    Module 5: Event Proposal and Approval
    Author: Tang Jun Ping (Member C)
    Committee proposes or edits an event, which also requests the venue.
--}}
@extends('layouts.app')
@section('title', $event->exists ? 'Edit proposal' : 'New event proposal')
@section('inline-errors', 'budget,date,description,end_time,facility_id,merit_points,quota,start_time,title')
@section('content')
    <x-page-head :title="$event->exists ? $event->title : 'New event proposal'" :crumbs="['Event proposals' => route('proposals.index'), ($event->exists ? 'Edit' : 'New') => '#']" :sub="$club->name" />
    @php
        $err = fn ($k) => $errors->has($k) ? ' is-invalid' : '';
        $date = old('date', request('date', $event->start_datetime?->toDateString()));
        $st = old('start_time', request('start_time', $event->start_datetime?->format('H:i')));
        $et = old('end_time', request('end_time', $event->end_datetime?->format('H:i')));
        $fac = old('facility_id', request('check_facility', $event->venueBooking?->facility_id));
    @endphp
    <form method="post" action="{{ $event->exists ? route('proposals.update', $event) : route('proposals.store') }}" class="row" novalidate>
        @csrf @if ($event->exists) @method('put') @endif
        <x-panel title="Event" :pad="true">
            <label class="fld"><span>Title</span><input class="inp{{ $err('title') }}" name="title" value="{{ old('title', $event->title) }}" maxlength="150">@error('title')<span class="err">{{ $message }}</span>@enderror</label>
            <label class="fld"><span>Description</span><textarea class="inp{{ $err('description') }}" name="description" rows="3">{{ old('description', $event->description) }}</textarea>@error('description')<span class="err">{{ $message }}</span>@enderror</label>
            <div class="grid2">
                <label class="fld"><span>Category</span><select class="inp" name="category">@foreach (['sports', 'academic', 'cultural', 'community'] as $c)<option value="{{ $c }}" @selected(old('category', $event->category) === $c)>{{ ucfirst($c) }}</option>@endforeach</select></label>
                <label class="fld"><span>Date</span><input class="inp{{ $err('date') }}" type="date" name="date" value="{{ $date }}" min="{{ today()->toDateString() }}">@error('date')<span class="err">{{ $message }}</span>@enderror</label>
                <label class="fld"><span>Starts</span><input class="inp{{ $err('start_time') }}" type="time" name="start_time" value="{{ $st }}">@error('start_time')<span class="err">{{ $message }}</span>@enderror</label>
                <label class="fld"><span>Ends</span><input class="inp{{ $err('end_time') }}" type="time" name="end_time" value="{{ $et }}">@error('end_time')<span class="err">{{ $message }}</span>@enderror</label>
                <label class="fld"><span>Places (quota)</span><input class="inp{{ $err('quota') }}" type="number" name="quota" min="1" value="{{ old('quota', $event->quota) }}">@error('quota')<span class="err">{{ $message }}</span>@enderror</label>
                <label class="fld"><span>Budget (RM)</span><input class="inp{{ $err('budget') }}" type="number" name="budget" min="0" step="0.01" value="{{ old('budget', $event->budget) }}">@error('budget')<span class="err">{{ $message }}</span>@enderror</label>
                <label class="fld"><span>Merit for attending</span><input class="inp{{ $err('merit_points') }}" type="number" name="merit_points" min="0" max="10" value="{{ old('merit_points', $event->merit_points) }}">@error('merit_points')<span class="err">{{ $message }}</span>@enderror<small>Committee members get a bonus of {{ \App\Support\CampusSettings::rule('committee_bonus') }}.</small></label>
            </div>
        </x-panel>
        <x-panel title="Venue" :pad="true" flex="1 1 320px" :maxw="420">
            <label class="fld"><span>Venue</span><select class="inp{{ $err('facility_id') }}" name="facility_id">@foreach ($venues as $v)<option value="{{ $v->id }}" @selected($fac == $v->id)>{{ $v->name }}, venue {{ $v->location }}</option>@endforeach</select>
                @error('facility_id')<span class="err">{{ $message }}</span>@else<small>Facilities Management approves every club venue.</small>@enderror</label>
            <button class="btn" type="submit" formmethod="get" formaction="{{ $event->exists ? route('proposals.edit', $event) : route('proposals.create') }}" formnovalidate name="check_facility" value="" onclick="this.value = this.form.facility_id.value">Check availability</button>
            @if ($availability)
                <x-note :tone="$availability['available'] ? 'ok' : 'warn'">
                    @if ($availability['available']) The venue is free at that time.
                    @elseif ($availability['facilityStatus'] !== 'available') The venue is {{ str_replace('_', ' ', $availability['facilityStatus']) }}.
                    @else {{ count($availability['clashes']) }} {{ count($availability['clashes']) === 1 ? 'booking overlaps' : 'bookings overlap' }}: {{ collect($availability['clashes'])->map(fn ($c) => $c['facility'].' '.substr($c['start'], 11, 5).' ('.$c['bookingType'].')')->join(', ') }}. Student bookings are moved by Facilities if approved. @endif
                </x-note>
            @endif
            <div style="display: flex; gap: 8px; justify-content: flex-end; flex-wrap: wrap; margin-top: auto">
                <button class="btn" type="submit" name="action" value="draft">Save draft</button>
                <button class="btn btn-primary" type="submit" name="action" value="submit">Submit for approval</button>
            </div>
        </x-panel>
    </form>
    @if ($event->exists && $event->status === 'draft')
        <form method="post" action="{{ route('proposals.destroy', $event) }}" onsubmit="return confirm('Delete this draft?')">@csrf @method('delete')<button class="btn btn-danger btn-sm" type="submit">Delete draft</button></form>
    @endif
@endsection
