{{--
    System settings (shared by all members).
    Author: Ng Shao Kang (Member A)
    Student Affairs edits booking, loan and club rules.
--}}
@extends('layouts.app')
@section('title', 'System settings')
@section('inline-errors', 'equipment_categories,facility_types')
@section('content')
    <x-page-head title="System settings" sub="Rules apply from the next booking, loan or proposal. Existing records keep their values." />
    <form method="post" action="{{ route('settings.update') }}" class="row" novalidate>
        @csrf @method('put')
        <x-panel title="Rules" :pad="true">
            <div class="grid2">
                @foreach (\App\Http\Controllers\SettingsController::RULES as $key => [$label, $min, $max, $unit])
                    <label class="fld"><span>{{ $label }}</span>
                        <span style="display: flex; gap: 8px; align-items: center"><input class="inp @error('rules.'.$key) is-invalid @enderror" type="number" name="rules[{{ $key }}]" min="{{ $min }}" max="{{ $max }}" value="{{ old('rules.'.$key, $rules[$key]) }}" style="width: 100px"><span class="muted">{{ $unit }}</span></span>
                        @error('rules.'.$key)<span class="err">{{ $message }}</span>@enderror</label>
                @endforeach
                <label class="fld"><span>Equipment due back by</span><input class="inp" type="time" name="loan_return_time" value="{{ old('loan_return_time', $rules['loan_return_time']) }}" style="width: 140px"></label>
            </div>
        </x-panel>
        <div style="flex: 1 1 340px; max-width: 460px; display: flex; flex-direction: column; gap: 16px; min-width: 0">
            <x-panel title="Lists" :pad="true" flex="0 0 auto">
                <label class="fld"><span>Facility types</span>
                    <textarea class="inp @error('facility_types') is-invalid @enderror" name="facility_types" rows="7">{{ old('facility_types', collect($types)->map(fn ($l, $k) => "$k = $l")->join("\n")) }}</textarea>
                    @error('facility_types')<span class="err">{{ $message }}</span>@else<small>One per line, key = label. Add a line to add a type.</small>@enderror</label>
                <label class="fld"><span>Equipment categories</span>
                    <textarea class="inp @error('equipment_categories') is-invalid @enderror" name="equipment_categories" rows="6">{{ old('equipment_categories', collect($categories)->map(fn ($l, $k) => "$k = $l")->join("\n")) }}</textarea>
                    @error('equipment_categories')<span class="err">{{ $message }}</span>@enderror</label>
                <label class="fld"><span>Equipment counter</span><input class="inp" name="equipment_counter" value="{{ old('equipment_counter', $counter) }}"></label>
                <button class="btn btn-primary" type="submit" style="align-self: flex-end">Save settings</button>
            </x-panel>
            <x-panel title="Campus map venues" flex="0 0 auto">
                @foreach ($venues as $n => $v)<div style="padding: 6px 16px; border-bottom: 1px solid #EAEEF2; font-size: 13px"><b>{{ $n }}</b> {{ $v['name'] }}</div>@endforeach
                <x-slot:foot><span class="muted">The 14 official venues of the Penang map.</span></x-slot:foot>
            </x-panel>
        </div>
    </form>
@endsection
