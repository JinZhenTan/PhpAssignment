{{--
    Module 7: Equipment Inventory and Status
    Author: Ng Wei Hong (Member D)
    Equipment inventory: types, tracked items, stock and status.
--}}
@extends('layouts.app')
@section('title', 'Equipment inventory')
@section('content')
    <x-page-head title="Equipment inventory" sub="Tracked items have their own tag. Consumables are counted." />
    @error('item')<x-note tone="bad">{{ $message }}</x-note>@enderror
    @if ($errors->any() && ! $errors->has('item'))<x-note tone="bad">{{ $errors->first() }}</x-note>@endif
    <div class="tabs" style="border-bottom: 1px solid #D9DEE4">
        <a href="{{ route('equipment.index') }}" @if ($tab === 'tracked') aria-current="page" @endif>Tracked items</a>
        <a href="{{ route('equipment.index', ['tab' => 'consumables']) }}" @if ($tab === 'consumables') aria-current="page" @endif>Consumables</a>
        <a href="{{ route('equipment.index', ['tab' => 'types']) }}" @if ($tab === 'types') aria-current="page" @endif>Equipment types</a>
    </div>
    @if ($tab === 'tracked')
        <x-panel>
            <x-slot:toolbar>
                <form method="get" style="display: contents">
                    <label class="search" style="background: #FFFFFF; max-width: 220px"><x-icon name="search" /><input type="search" name="q" value="{{ request('q') }}" placeholder="Tag, e.g. BR-014" aria-label="Find a tag"></label>
                    <select class="inp" name="category" style="width: auto" onchange="this.form.submit()" aria-label="Category"><option value="">All categories</option>@foreach ($categories as $k => $l)<option value="{{ $k }}" @selected(request('category') === $k)>{{ $l }}</option>@endforeach</select>
                    <select class="inp" name="status" style="width: auto" onchange="this.form.submit()" aria-label="Status"><option value="">All statuses</option>@foreach (['available', 'reserved', 'on_loan', 'overdue', 'damaged', 'retired', 'lost'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>@endforeach</select>
                    <span class="muted" style="margin-left: auto; font-size: 13px">{{ $items->total() }} items</span>
                </form>
            </x-slot:toolbar>
            <div style="overflow-x: auto"><table class="tbl" style="min-width: 900px">
                <thead><tr><th>Tag</th><th>Item</th><th>Holder</th><th>Condition</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($items as $i)
                    @php $line = $i->loanLines->first(); @endphp
                    <tr>
                        <td style="white-space: nowrap"><b style="font-weight: 600">{{ $i->item_code }}</b></td>
                        <td>{{ $i->equipment->name }}</td>
                        <td>@if ($line){{ $line->loan->student->user->name }}<br><span class="muted" style="font-size: 13px">due {{ $line->loan->due_at->format('D H:i') }}</span>@else<span class="muted">Counter</span>@endif</td>
                        <td>{{ $i->condition_note ?? 'Good' }}</td>
                        <td><x-status :value="$i->status" /></td>
                        <td style="text-align: right">
                            @unless (in_array($i->status, ['reserved', 'on_loan', 'overdue']))
                                <form method="post" action="{{ route('equipment.items.update', $i) }}" style="display: flex; gap: 4px; justify-content: flex-end">@csrf @method('put')
                                    <select class="inp" name="status" style="width: 120px; height: 28px" aria-label="Status of {{ $i->item_code }}">@foreach (['available', 'damaged', 'retired', 'lost'] as $s)<option value="{{ $s }}" @selected($i->status === $s)>{{ ucfirst($s) }}</option>@endforeach</select>
                                    <input class="inp" name="condition_note" value="{{ $i->condition_note }}" placeholder="Condition" style="width: 140px; height: 28px" aria-label="Condition of {{ $i->item_code }}">
                                    <button class="btn btn-sm" type="submit">Save</button></form>
                            @endunless
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            <x-slot:foot><span></span>{{ $items->links('partials.pager') }}</x-slot:foot>
        </x-panel>
    @elseif ($tab === 'consumables')
        <x-panel>
            <table class="tbl"><thead><tr><th>Item</th><th>In stock</th><th>Per loan</th><th><span class="sr-only">Actions</span></th></tr></thead><tbody>
            @foreach ($types->where('is_tracked', false) as $t)
                <tr><td><b style="font-weight: 600">{{ $t->name }}</b></td><td>{{ $t->stock_quantity }}</td><td>{{ $t->max_per_loan }}</td>
                    <td style="text-align: right"><form method="post" action="{{ route('equipment.restock', $t) }}" style="display: flex; gap: 4px; justify-content: flex-end">@csrf
                        <input class="inp" type="number" name="add" placeholder="+20" style="width: 90px; height: 28px" aria-label="Change stock of {{ $t->name }}"><button class="btn btn-sm" type="submit">Update stock</button></form></td></tr>
            @endforeach
            </tbody></table>
        </x-panel>
    @else
        <div class="row">
            <x-panel>
                <table class="tbl"><thead><tr><th>Type</th><th>Category</th><th>Kind</th><th>Available</th><th>Add tags</th></tr></thead><tbody>
                @foreach ($types as $t)
                    <tr><td><b style="font-weight: 600">{{ $t->name }}</b></td><td>{{ $categories[$t->category] ?? $t->category }}</td><td>{{ $t->is_tracked ? 'Tracked' : 'Consumable' }}</td>
                        <td>{{ $t->is_tracked ? $t->available_count.' of '.$t->items_count : $t->stock_quantity }}</td>
                        <td>@if ($t->is_tracked)<form method="post" action="{{ route('equipment.items.store', $t) }}" style="display: flex; gap: 4px">@csrf
                            <input class="inp" name="prefix" placeholder="BR" maxlength="4" style="width: 60px; height: 28px" aria-label="Tag prefix" value="{{ \Illuminate\Support\Str::before($t->items()->value('item_code') ?? '', '-') }}">
                            <input class="inp" type="number" name="count" value="1" min="1" max="50" style="width: 64px; height: 28px" aria-label="How many tags">
                            <button class="btn btn-sm" type="submit">Add</button></form>@endif</td></tr>
                @endforeach
                </tbody></table>
            </x-panel>
            <x-panel title="Add equipment type" flex="1 1 300px" :maxw="380">
                <form method="post" action="{{ route('equipment.types.store') }}" class="panel-body">@csrf
                    <label class="fld"><span>Name</span><input class="inp" name="name" value="{{ old('name') }}" required></label>
                    <label class="fld"><span>Category</span><select class="inp" name="category">@foreach ($categories as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select><small>Categories are edited in System settings.</small></label>
                    <label class="fld"><span>Kind</span><select class="inp" name="is_tracked"><option value="1">Tracked by tag</option><option value="0">Consumable</option></select></label>
                    <div class="grid2"><label class="fld"><span>Stock (consumable)</span><input class="inp" type="number" name="stock_quantity" min="0" value="0"></label>
                        <label class="fld"><span>Max per loan</span><input class="inp" type="number" name="max_per_loan" min="1" value="2"></label></div>
                    <button class="btn btn-primary" type="submit" style="align-self: flex-end">Add type</button>
                </form>
            </x-panel>
        </div>
    @endif
@endsection
