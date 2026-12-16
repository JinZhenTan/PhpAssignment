<?php

/*
 * Module 7: Equipment Inventory and Status
 * Author: Ng Wei Hong (Member D)
 * Equipment types, tagged items with status and condition, consumable stock.
 */

namespace App\Http\Controllers\Equipment;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\EquipmentItem;
use App\Support\CampusSettings;
use Illuminate\Http\RedirectResponse;
use App\Support\ListSort;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use App\Support\Images;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['consumables', 'types'], true) ? $request->query('tab') : 'tracked';
        $sort = ListSort::from($request, ['tag' => ['Tag', 'text'], 'item' => ['Item', 'text'], 'status' => ['Status', 'text']], 'tag');
        $items = EquipmentItem::with(['equipment', 'loanLines' => fn ($q) => $q->whereNull('return_condition')->whereHas('loan', fn ($l) => $l->whereIn('status', ['requested', 'collected', 'overdue']))->with('loan.student.user')])
            ->when($request->filled('category'), fn ($q) => $q->whereHas('equipment', fn ($e) => $e->where('category', $request->category)))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), fn ($q) => $q->where('item_code', 'like', \App\Support\Like::contains((string) $request->string('q'))))
            ->tap(fn ($q) => $sort->apply($q, [
                'tag'    => 'item_code',
                'item'   => fn ($q, $dir) => $q->orderBy(Equipment::select('name')->whereColumn('equipment.id', 'equipment_items.equipment_id'), $dir),
                'status' => 'status',
            ]))->orderBy('item_code')->paginate(20)->withQueryString();

        return view('equipment.inventory', [
            'tab' => $tab, 'items' => $items, 'sort' => $sort,
            'types' => Equipment::withCount(['items', 'items as available_count' => fn ($q) => $q->where('status', 'available')])->orderBy('name')->get(),
            'categories' => CampusSettings::get('equipment_categories'),
        ]);
    }

    public function storeType(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'           => ['required', 'string', 'max:100', 'unique:equipment,name'],
            'category'       => ['required', Rule::in(array_keys(CampusSettings::get('equipment_categories')))],
            'is_tracked'     => ['required', 'boolean'],
            'stock_quantity' => ['nullable', 'integer', 'between:0,10000'],
            'max_per_loan'   => ['required', 'integer', 'between:1,20'],
        ]);
        $request->validate(['image' => Images::rule()]);
        $data['stock_quantity'] = $data['is_tracked'] ? 0 : ($data['stock_quantity'] ?? 0);
        Images::apply($request, Equipment::create($data), 'equipment');

        return back()->with('status', $data['name'].' added.');
    }

    /** Add, change or remove the photo of an equipment type. */
    public function typeImage(Request $request, Equipment $equipment): RedirectResponse
    {
        $request->validate(['image' => Images::rule()]);
        Images::apply($request, $equipment, 'equipment');

        return back()->with('status', $equipment->name.' photo updated.');
    }

    public function addItems(Request $request, Equipment $equipment): RedirectResponse
    {
        abort_unless($equipment->is_tracked, 422);
        $data = $request->validate(['prefix' => ['required', 'alpha', 'max:4'], 'count' => ['required', 'integer', 'between:1,50']]);
        $prefix = strtoupper($data['prefix']);
        $last = EquipmentItem::where('item_code', 'like', $prefix.'-%')->get()->map(fn ($i) => (int) Str::after($i->item_code, '-'))->max() ?? 0;
        for ($i = 1; $i <= $data['count']; $i++) {
            EquipmentItem::create(['equipment_id' => $equipment->id, 'item_code' => $prefix.'-'.str_pad((string) ($last + $i), 3, '0', STR_PAD_LEFT), 'status' => 'available']);
        }

        return back()->with('status', $data['count'].' '.$equipment->name.' '.\Illuminate\Support\Str::plural('tag', (int) $data['count']).' added from '.$prefix.'-'.str_pad((string) ($last + 1), 3, '0', STR_PAD_LEFT).'.');
    }

    public function updateItem(Request $request, EquipmentItem $item): RedirectResponse
    {
        $data = $request->validate([
            'status'         => ['required', 'in:available,damaged,retired,lost'],
            'condition_note' => ['nullable', 'string', 'max:255'],
            'image'          => Images::rule(),
        ]);
        if (in_array($item->status, ['reserved', 'on_loan', 'overdue'], true)) {
            return back()->withErrors(['item' => $item->item_code.' is out on a loan. Record the return at the loan counter.']);
        }
        $item->update(['status' => $data['status'], 'condition_note' => $data['condition_note'] ?? null]);
        // An optional photo of the item's condition, for example the damage found on return.
        Images::apply($request, $item, 'items');

        return back()->with('status', $item->item_code.' is now '.$data['status'].'.');
    }

    public function restock(Request $request, Equipment $equipment): RedirectResponse
    {
        abort_if($equipment->is_tracked, 422);
        $data = $request->validate(['add' => ['required', 'integer', 'between:-1000,10000', 'not_in:0']]);
        if ($equipment->stock_quantity + $data['add'] < 0) {
            return back()->withErrors(['item' => 'Stock cannot go below zero.']);
        }
        $equipment->increment('stock_quantity', $data['add']);

        return back()->with('status', $equipment->name.' stock is now '.$equipment->stock_quantity.'.');
    }
}
