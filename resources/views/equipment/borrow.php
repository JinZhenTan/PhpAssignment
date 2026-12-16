<?php /*
    Module 8: Equipment Loan and Return
    Author: Ng Wei Hong (Member D)
    A student requests equipment to borrow.
*/ ?>
<?php $pageTitle = 'Borrow equipment'; ?>
<?php ob_start(); ?>
<?php
    $counter = \App\Support\CampusSettings::get('equipment_counter');
    $returnBy = \App\Support\CampusSettings::rule('loan_return_time');
    $full = $inUse >= $limit;
?>
<div class="page-head">
	<div>
		<h1>Borrow equipment</h1>
		<p>Collect at the <?= e($counter) ?> and return by <?= e($returnBy) ?> the same day, or when your booking ends. Tagged items count toward your limit of <?= e($limit) ?>.</p>
	</div>
	<div class="page-actions"><a class="btn" href="<?= e(route('loans.mine')) ?>"><?= icon('clock') ?>My loans</a></div>
</div>
<?php if ($errors->has('loan')): ?>
	<div class="note note-bad">
		<?= icon('alert') ?>
		<span><?= e($errors->first('loan')) ?></span>
	</div>
<?php endif; ?>
<?php if ($block): ?>
	<div class="note note-bad" role="alert">
		<?= icon('alert', 20) ?>
		<span class="note-text">
			<b>You cannot borrow right now</b>
			<span><?= e($block) ?></span>
		</span>
	</div>
<?php elseif ($full): ?>
	<div class="note note-warn">
		<?= icon('alert', 20) ?>
		<span class="note-text">
			<b><?= e($inUse) ?> of <?= e($limit) ?> tagged items in use</b>
			<span>Return one to borrow another tagged item. Consumables are still open to you.</span>
		</span>
		<a class="btn btn-sm note-act" href="<?= e(route('loans.mine')) ?>">See my loans</a>
	</div>
<?php endif; ?>
<form method="get" class="panel filter-bar" role="search">
	<label class="search filter-search">
		<?= icon('search') ?>
		<input type="search" name="q" value="<?= e($search) ?>" placeholder="Search equipment" aria-label="Search equipment" maxlength="60">
	</label>
	<select class="w-auto inp" name="category" aria-label="Category" onchange="this.form.submit()">
		<option value="">All categories</option>
		<?php foreach ($categories as $value => $label): ?>
			<option value="<?= e($value) ?>" <?= $category === $value ? 'selected' : '' ?>><?= e($label) ?></option>
		<?php endforeach; ?>
	</select>
	<label class="check-pick">
		<input type="checkbox" name="stock" value="yes" <?= $inStock ? 'checked' : '' ?> onchange="this.form.submit()">
		Only items in stock
	</label>
	<button class="btn" type="submit">Search</button>
	<?php if ($search !== '' || $category || $inStock): ?>
		<a class="btn" href="<?= e(route('loans.create')) ?>">Clear</a>
	<?php endif; ?>
</form>
<form method="post" action="<?= e(route('loans.store')) ?>" class="row">
	<?= csrf_field() ?>
	<div class="flex-main min-w-0 d-flex flex-column gap-16">
		<?php if ($equipment->isEmpty()): ?>
			<section class="panel">
				<?= empty_state('No equipment matches these filters', 'Try another category or search word.', ['Show everything', route('loans.create')], 'box') ?>
			</section>
		<?php endif; ?>
		<?php foreach ($equipment as $group => $list): ?>
			<section class="panel overflow-hidden">
				<div class="panel-head">
					<h2><?= e($group) ?></h2>
				</div>
				<?php foreach ($list as $e): ?>
					<?php $locked = $e->is_tracked && $full; $none = $e->availableNow === 0; ?>
					<div class="<?= e(css_class(['item-row' => true, 'is-off' => $locked || $none])) ?>">
						<?= image_view($e->imageUrl(), $e->name, 'img-view img-thumb') ?>
						<span class="item-name">
							<b class="cell-title"><?= e($e->name) ?></b>
							<span class="muted"><?= e($e->is_tracked ? 'Tagged, must be returned' : 'Consumable, not returned') ?></span>
						</span>
						<span class="<?= e(css_class(['item-stock' => true, 'is-low' => ! $none && $e->availableNow <= 2, 'is-none' => $none])) ?>"><?= e($none ? 'None left' : $e->availableNow.' available') ?></span>
						<?php if ($block): ?>
							<span class="item-lock">Not now</span>
						<?php elseif ($locked): ?>
							<span class="item-lock">Limit reached</span>
						<?php elseif ($none): ?>
							<span class="item-lock">Out</span>
						<?php else: ?>
							<select class="inp item-qty" name="qty[<?= e($e->id) ?>]" aria-label="How many <?= e($e->name) ?>">
								<?php for ($i = 0; $i <= min($e->max_per_loan, $e->availableNow); $i++): ?>
									<option value="<?= e($i) ?>" <?= (old('qty.'.$e->id) == $i) ? 'selected' : '' ?>><?= e($i) ?></option>
								<?php endfor; ?>
							</select>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</section>
		<?php endforeach; ?>
	</div>
	<section class="flex-300 min-w-0 maxw-380 panel form-card side-sticky">
		<h2 class="m-0 fs-18 fw-semibold">Your request</h2>
		<div class="<?= e(css_class(['stat' => true, 'stat-warn' => $full])) ?>"> <span class="stat-label">Tagged items you hold</span> <b class="stat-value"><?= e($inUse) ?> of <?= e($limit) ?></b> </div>
		<label class="fld">
			<span>For a booking today (optional)</span>
			<select class="inp" name="booking_id" <?= $block ? 'disabled' : '' ?>>
				<option value="">No booking, return by <?= e($returnBy) ?> today</option>
				<?php foreach ($bookings as $b): ?>
					<option value="<?= e($b->id) ?>" <?= (old('booking_id') == $b->id) ? 'selected' : '' ?>><?= e($b->facility->name) ?>, <?= e($b->start_datetime->format('D j M')) ?> <?= e($b->timeRange()) ?></option>
				<?php endforeach; ?>
			</select>
			<small>Linked items are due back when the booking ends. For a booking on another day, borrow on that day.</small>
		</label>
		<button class="btn btn-primary btn-block" type="submit" <?= ($block) ? 'disabled' : '' ?>>Request items</button>
		<span class="muted">Show your loan code at the counter. Late or damaged returns count toward a borrowing ban.</span>
	</section>
</form>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
