{{--
    Module 3: Facility Management and Fault Reporting
    Author: Tan Jin Zhen (Member B)
    Facility staff add or edit a facility.
--}}
@extends('layouts.app')
@section('title', $facility->exists ? $facility->name : 'Add facility')
@section('inline-errors', 'close_time,name,parent_id')
@section('content')
    <x-page-head :title="$facility->exists ? $facility->name : 'Add facility'" :crumbs="['Facilities' => route('facilities.index'), ($facility->exists ? $facility->name : 'Add facility') => '#']"
        sub="Changes apply to new bookings only. Existing bookings keep their times." />
    <form method="post" action="{{ $facility->exists ? route('facilities.update', $facility) : route('facilities.store') }}" class="row" novalidate>
        @csrf @if ($facility->exists) @method('put') @endif
        @php $err = fn ($k) => $errors->has($k) ? ' is-invalid' : ''; @endphp
        <x-panel title="Details" :pad="true">
            <div class="grid2">
                <label class="fld"><span>Name</span><input class="inp{{ $err('name') }}" name="name" value="{{ old('name', $facility->name) }}" required>@error('name')<span class="err">{{ $message }}</span>@enderror</label>
                <label class="fld"><span>Type</span><select class="inp" name="type">@foreach ($types as $k => $l)<option value="{{ $k }}" @selected(old('type', $facility->type) === $k)>{{ $l }}</option>@endforeach</select><small>Types are edited in System settings.</small></label>
                <label class="fld"><span>Venue on the map</span><select class="inp" name="location">@foreach ($venues as $n => $v)<option value="{{ $n }}" @selected((string) old('location', $facility->location) === (string) $n)>{{ $v['name'] }} ({{ $n }})</option>@endforeach</select></label>
                <label class="fld"><span>Inside</span><select class="inp{{ $err('parent_id') }}" name="parent_id"><option value="">Nothing</option>@foreach ($parents as $p)<option value="{{ $p->id }}" @selected(old('parent_id', $facility->parent_id) == $p->id)>{{ $p->name }} ({{ $p->location }})</option>@endforeach</select>
                    @error('parent_id')<span class="err">{{ $message }}</span>@else<small>Booking either one blocks the other.</small>@enderror</label>
                <label class="fld"><span>Capacity</span><input class="inp" type="number" name="capacity" min="1" value="{{ old('capacity', $facility->capacity) }}"></label>
                <label class="fld"><span>Status</span><select class="inp" name="status">@foreach (['available' => 'Available', 'under_maintenance' => 'Under maintenance', 'inactive' => 'Retired'] as $k => $l)<option value="{{ $k }}" @selected(old('status', $facility->status) === $k)>{{ $l }}</option>@endforeach</select></label>
            </div>
        </x-panel>
        <x-panel title="Booking rules" :pad="true" flex="1 1 320px" :maxw="420">
            <label class="fld"><span>Who can book</span><select class="inp" name="bookable_by">@foreach (['student' => 'Students', 'club' => 'Clubs, with approval', 'both' => 'Students and clubs'] as $k => $l)<option value="{{ $k }}" @selected(old('bookable_by', $facility->bookable_by) === $k)>{{ $l }}</option>@endforeach</select></label>
            <div class="grid2">
                <label class="fld"><span>Opens</span><input class="inp" type="time" name="open_time" value="{{ old('open_time', substr($facility->open_time, 0, 5)) }}"></label>
                <label class="fld"><span>Closes</span><input class="inp{{ $err('close_time') }}" type="time" name="close_time" value="{{ old('close_time', substr($facility->close_time, 0, 5)) }}">@error('close_time')<span class="err">{{ $message }}</span>@enderror</label>
                <label class="fld"><span>Longest booking (hours)</span><input class="inp" type="number" name="max_hours_per_booking" min="1" max="12" value="{{ old('max_hours_per_booking', $facility->max_hours_per_booking) }}"></label>
                <label class="fld"><span>Days ahead</span><input class="inp" type="number" name="advance_days" min="1" max="60" value="{{ old('advance_days', $facility->advance_days) }}"></label>
            </div>
            <div style="display: flex; gap: 8px; justify-content: flex-end"><a class="btn" href="{{ route('facilities.index') }}">Cancel</a><button class="btn btn-primary" type="submit">Save facility</button></div>
        </x-panel>
    </form>
@endsection
