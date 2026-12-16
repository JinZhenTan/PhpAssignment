<?php /*
    Module 7: Equipment Inventory and Status
    Author: Ng Wei Hong (Member D)
    Equipment inventory: types, tracked items, stock and status.
*/ ?>
<?php $pageTitle = 'Equipment inventory'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<h1>Equipment inventory</h1>
		<p>Tracked items have their own tag. Consumables are counted.</p>
	</div>
</div>
<?php if ($errors->has('item')): $message = $errors->first('item'); ?>
	<div class="note note-bad">
		<?= icon('alert') ?>
		<span><?= e($message) ?></span>
	</div>
<?php endif; ?>
<?php if ($errors->any() && ! $errors->has('item')): ?>
	<div class="note note-bad">
		<?= icon('alert') ?>
		<span><?= e($errors->first()) ?></span>
	</div>
<?php endif; ?>
<div class="border-b tabs">
	<a href="<?= e(route('equipment.index')) ?>" <?php if ($tab === 'tracked'): ?> aria-current="page" <?php endif; ?>>Tracked items</a>
	<a href="<?= e(route('equipment.index', ['tab' => 'consumables'])) ?>" <?php if ($tab === 'consumables'): ?> aria-current="page" <?php endif; ?>>Consumables</a>
	<a href="<?= e(route('equipment.index', ['tab' => 'types'])) ?>" <?php if ($tab === 'types'): ?> aria-current="page" <?php endif; ?>>Equipment types</a>
</div>
<?php if ($tab === 'tracked'): ?>
	<section class="flex-main min-w-0 overflow-hidden panel">
		<div class="panel-toolbar">
			<form class="d-contents" method="get">
				<label class="bg-white maxw-220 search">
					<?= icon('search') ?>
					<input type="search" name="q" value="<?= e(request('q')) ?>" placeholder="Tag, e.g. BR-014" aria-label="Find a tag">
				</label>
				<select class="w-auto inp" name="category" onchange="this.form.submit()" aria-label="Category">
					<option value="">All categories</option>
					<?php foreach ($categories as $k => $l): ?>
						<option value="<?= e($k) ?>" <?= (request('category') === $k) ? 'selected' : '' ?>><?= e($l) ?></option>
					<?php endforeach; ?>
				</select>
				<select class="w-auto inp" name="status" onchange="this.form.submit()" aria-label="Status">
					<option value="">All statuses</option>
					<?php foreach (['available', 'reserved', 'on_loan', 'overdue', 'damaged', 'retired', 'lost'] as $s): ?>
						<option value="<?= e($s) ?>" <?= (request('status') === $s) ? 'selected' : '' ?>><?= e(ucfirst(str_replace('_', ' ', $s))) ?></option>
					<?php endforeach; ?>
				</select>
				<?= sort_select($sort) ?> <span class="ms-auto fs-13 muted"><?= e($items->total()) ?> items</span>
			</form>
		</div>
		<div class="scroll-x">
			<table class="minw-900 tbl">
				<thead>
					<tr>
						<?= sort_th($sort, 'tag') ?> <?= sort_th($sort, 'item') ?>
						<th>Holder</th>
						<th>Condition</th>
						<?= sort_th($sort, 'status') ?>
						<th><span class="sr-only">Actions</span></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($items as $i): ?>
						<?php $line = $i->loanLines->first();
?>
						<tr>
							<td class="text-nowrap"><b class="fw-semibold"><?= e($i->item_code) ?></b></td>
							<td><?= e($i->equipment->name) ?></td>
							<td>
								<?php if ($line): ?>
									<?= e($line->loan->student->user->name) ?><br><span class="fs-13 muted">due <?= e($line->loan->due_at->format('D H:i')) ?></span>
								<?php else: ?>
									<span class="muted">Counter</span>
								<?php endif; ?>
							</td>
							<td class="muted"><span class="d-flex gap-8 items-center"><?= image_view($i->imageUrl(), 'Condition of '.$i->item_code, 'img-view img-thumb') ?><span><?= e($i->condition_note ?? 'Good') ?></span></span></td>
							<td><?= status_badge($i->status) ?></td>
							<td class="text-end">
								<?php if (! (in_array($i->status, ['reserved', 'on_loan', 'overdue']))): ?>
									<?= drawer_button('item-'.$i->id, 'Update') ?> <?= drawer_start('item-'.$i->id, $i->item_code, $i->equipment->name) ?>
									<form class="d-flex flex-column gap-16" id="item-form-<?= e($i->id) ?>" method="post" action="<?= e(route('equipment.items.update', $i)) ?>" enctype="multipart/form-data">
										<?= csrf_field() ?>
										<?= method_field('put') ?>
										<label class="fld">
											<span>Status</span>
											<select class="inp" name="status">
												<?php foreach (['available' => 'Available, can be lent', 'damaged' => 'Damaged, kept off loan', 'retired' => 'Retired', 'lost' => 'Lost'] as $s => $l): ?>
													<option value="<?= e($s) ?>" <?= ($i->status === $s) ? 'selected' : '' ?>><?= e($l) ?></option>
												<?php endforeach; ?>
											</select>
										</label>
										<label class="fld">
											<span>Condition</span>
											<input class="inp" name="condition_note" value="<?= e($i->condition_note) ?>" placeholder="For example: grip worn, one string loose">
										</label>
										<?= image_field('Condition photo (optional)', $i->imageUrl(), 'For example the damage found when it came back. JPG, PNG or WebP, up to 4 MB.') ?>
									</form>
									<?= drawer_foot() ?> <button class="btn" type="button" data-close>Cancel</button> <button class="btn btn-primary" type="submit" form="item-form-<?= e($i->id) ?>">Save</button> <?= drawer_end() ?>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<div class="panel-foot">
			<span></span>
			<?= e($items->links('partials.pager')) ?>
		</div>
	</section>
<?php elseif ($tab === 'consumables'): ?>
	<section class="flex-main min-w-0 overflow-hidden panel">
		<table class="tbl">
			<thead>
				<tr>
					<th>Item</th>
					<th>In stock</th>
					<th>Per loan</th>
					<th><span class="sr-only">Actions</span></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($types->where('is_tracked', false) as $t): ?>
					<tr>
						<td><b class="fw-semibold"><?= e($t->name) ?></b></td>
						<td><?= e($t->stock_quantity) ?></td>
						<td><?= e($t->max_per_loan) ?></td>
						<td class="text-end">
							<form class="d-flex gap-4 justify-end" method="post" action="<?= e(route('equipment.restock', $t)) ?>">
								<?= csrf_field() ?>
								<input class="w-90 h-28 inp" type="number" name="add" placeholder="+20" aria-label="Change stock of <?= e($t->name) ?>">
								<button class="btn btn-sm" type="submit">Update stock</button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</section>
<?php else: ?>
	<div class="row">
		<section class="flex-main min-w-0 overflow-hidden panel">
			<table class="tbl">
				<thead>
					<tr>
						<th>Photo</th>
						<th>Type</th>
						<th>Category</th>
						<th>Kind</th>
						<th>Available</th>
						<th>Add tags</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($types as $t): ?>
						<tr>
							<td>
								<div class="d-flex items-center gap-8">
									<?= image_view($t->imageUrl(), $t->name, 'img-view img-thumb') ?>
									<form method="post" action="<?= e(route('equipment.types.image', $t)) ?>" enctype="multipart/form-data">
										<?= csrf_field() ?>
										<label class="btn btn-sm file-btn">
											<?= icon('upload') ?>
											<?= e($t->image_path ? 'Change' : 'Add') ?>
											<input type="file" name="image" accept="image/jpeg,image/png,image/webp" onchange="this.form.submit()" aria-label="Photo of <?= e($t->name) ?>">
										</label>
									</form>
								</div>
							</td>
							<td><b class="fw-semibold"><?= e($t->name) ?></b></td>
							<td><?= e($categories[$t->category] ?? $t->category) ?></td>
							<td><?= e($t->is_tracked ? 'Tracked' : 'Consumable') ?></td>
							<td><?= e($t->is_tracked ? $t->available_count.' of '.$t->items_count : $t->stock_quantity) ?></td>
							<td>
								<?php if ($t->is_tracked): ?>
									<form class="d-flex gap-4" method="post" action="<?= e(route('equipment.items.store', $t)) ?>">
										<?= csrf_field() ?>
										<input class="w-60 h-28 inp" name="prefix" placeholder="BR" maxlength="4" aria-label="Tag prefix" value="<?= e(\Illuminate\Support\Str::before($t->items()->value('item_code') ?? '', '-')) ?>">
										<input class="w-64 h-28 inp" type="number" name="count" value="1" min="1" max="50" aria-label="How many tags">
										<button class="btn btn-sm" type="submit">Add</button>
									</form>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</section>
		<section class="flex-300 min-w-0 maxw-380 overflow-hidden panel">
			<div class="panel-head">
				<h2>Add equipment type</h2>
			</div>
			<form method="post" action="<?= e(route('equipment.types.store')) ?>" class="panel-body" enctype="multipart/form-data">
				<?= csrf_field() ?>
				<label class="fld">
					<span>Name</span>
					<input class="inp" name="name" value="<?= e(old('name')) ?>" required>
				</label>
				<label class="fld">
					<span>Category</span>
					<select class="inp" name="category">
						<?php foreach ($categories as $k => $l): ?>
							<option value="<?= e($k) ?>"><?= e($l) ?></option>
						<?php endforeach; ?>
					</select>
					<small>Categories are edited in System settings.</small>
				</label>
				<label class="fld">
					<span>Kind</span>
					<select class="inp" name="is_tracked">
						<option value="1">Tracked by tag</option>
						<option value="0">Consumable</option>
					</select>
				</label>
				<div class="grid2">
					<label class="fld">
						<span>Stock (consumable)</span>
						<input class="inp" type="number" name="stock_quantity" min="0" value="0">
					</label>
					<label class="fld">
						<span>Max per loan</span>
						<input class="inp" type="number" name="max_per_loan" min="1" value="2">
					</label>
				</div>
				<?= image_field('Photo (optional)') ?>
				<button class="self-end btn btn-primary" type="submit">Add type</button>
			</form>
		</section>
	</div>
<?php endif; ?>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
