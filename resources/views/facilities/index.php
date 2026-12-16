<?php /*
    Module 3: Facility Management and Fault Reporting
    Author: Tan Jin Zhen (Member B)
    List of facilities.
*/ ?>
<?php $pageTitle = 'Facilities'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<h1>Facilities</h1>
		<p>Every bookable space on campus. New facilities appear on the campus map straight away.</p>
	</div>
	<div class="page-actions">
		<?= cal_link(['show' => ['booking'], 'view' => 'week', 'label' => 'Bookings calendar']) ?>
		<a class="btn btn-primary" href="<?= e(route('facilities.create')) ?>"><?= icon('plus') ?>Add facility</a>
	</div>
</div>
<section class="flex-main min-w-0 overflow-hidden panel">
	<div class="panel-toolbar">
		<form class="d-contents" method="get">
			<select class="w-auto inp" name="venue" onchange="this.form.submit()" aria-label="Venue">
				<option value="">All venues</option>
				<?php foreach ($venues as $n => $v): ?>
					<option value="<?= e($n) ?>" <?= (request('venue') == $n) ? 'selected' : '' ?>><?= e($v['short']) ?> (<?= e($n) ?>)</option>
				<?php endforeach; ?>
			</select>
			<select class="w-auto inp" name="status" onchange="this.form.submit()" aria-label="Status">
				<option value="">All statuses</option>
				<?php foreach (['available' => 'Available', 'under_maintenance' => 'Under maintenance', 'inactive' => 'Retired'] as $k => $l): ?>
					<option value="<?= e($k) ?>" <?= (request('status') === $k) ? 'selected' : '' ?>><?= e($l) ?></option>
				<?php endforeach; ?>
			</select>
			<select class="w-auto inp" name="type" onchange="this.form.submit()" aria-label="Type">
				<option value="">All types</option>
				<?php foreach ($types as $k => $l): ?>
					<option value="<?= e($k) ?>" <?= (request('type') === $k) ? 'selected' : '' ?>><?= e($l) ?></option>
				<?php endforeach; ?>
			</select>
			<?= sort_select($sort) ?> <span class="ms-auto fs-13 muted"><?= e($facilities->count()) ?> facilities</span>
		</form>
	</div>
	<div class="scroll-x">
		<table class="minw-820 tbl">
			<thead>
				<tr>
					<?= sort_th($sort, 'name') ?> <?= sort_th($sort, 'type') ?> <?= sort_th($sort, 'venue') ?>
					<th>Inside</th>
					<th>Who can book</th>
					<?= sort_th($sort, 'status') ?>
					<th><span class="sr-only">Actions</span></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($facilities as $f): ?>
					<tr>
						<td><b class="fw-semibold"><?= e($f->name) ?></b><br><span class="fs-13 muted"><?= e($f->bookable_by === 'club' ? 'Capacity '.$f->capacity : 'Up to '.$f->max_hours_per_booking.' hours') ?></span></td>
						<td><?= e($f->typeLabel()) ?></td>
						<td><?= e($venues[$f->location]['short'] ?? $f->location) ?> (<?= e($f->location) ?>)</td>
						<td><?= e($f->parent?->name ?? 'None') ?></td>
						<td><?= e(['student' => 'Students', 'club' => 'Clubs, with approval', 'both' => 'Students and clubs'][$f->bookable_by]) ?></td>
						<td>
							<?php if ($f->status === 'inactive'): ?>
								<span class="badge badge-muted">Retired</span>
							<?php else: ?>
								<?= status_badge($f->status) ?>
							<?php endif; ?>
						</td>
						<td class="text-end"><a class="btn btn-sm" href="<?= e(route('facilities.edit', $f)) ?>">Edit</a></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</section>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
