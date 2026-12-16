<?php /*
    Module 3: Facility Management and Fault Reporting
    Author: Tan Jin Zhen (Member B)
    Facility staff add or edit a facility.
*/ ?>
<?php $pageTitle = $facility->exists ? $facility->name : 'Add facility'; ?>
<?php $pageInlineErrors = 'close_time,image,name,parent_id'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<?= breadcrumbs(['Facilities' => route('facilities.index'), ($facility->exists ? $facility->name : 'Add facility') => '#']) ?>
		<h1><?= e($facility->exists ? $facility->name : 'Add facility') ?></h1>
		<p>Changes apply to new bookings only. Existing bookings keep their times.</p>
	</div>
</div>
<form method="post" action="<?= e($facility->exists ? route('facilities.update', $facility) : route('facilities.store')) ?>" class="row" enctype="multipart/form-data" novalidate>
	<?= csrf_field() ?>
	<?php if ($facility->exists): ?>
		<?= method_field('put') ?>
	<?php endif; ?>
	<?php $err = fn ($k) => $errors->has($k) ? ' is-invalid' : '';
?>
	<section class="flex-main min-w-0 overflow-hidden panel">
		<div class="panel-head">
			<h2>Details</h2>
		</div>
		<div class="panel-body">
			<div class="grid2">
				<label class="fld">
					<span>Name</span>
					<input class="inp<?= e($err('name')) ?>" name="name" value="<?= e(old('name', $facility->name)) ?>" required>
					<?php if ($errors->has('name')): $message = $errors->first('name'); ?>
						<span class="err"><?= e($message) ?></span>
					<?php endif; ?>
				</label>
				<label class="fld">
					<span>Type</span>
					<select class="inp" name="type">
						<?php foreach ($types as $k => $l): ?>
							<option value="<?= e($k) ?>" <?= (old('type', $facility->type) === $k) ? 'selected' : '' ?>><?= e($l) ?></option>
						<?php endforeach; ?>
					</select>
					<small>Types are edited in System settings.</small>
				</label>
				<label class="fld">
					<span>Venue on the map</span>
					<select class="inp" name="location">
						<?php foreach ($venues as $n => $v): ?>
							<option value="<?= e($n) ?>" <?= ((string) old('location', $facility->location) === (string) $n) ? 'selected' : '' ?>><?= e($v['name']) ?> (<?= e($n) ?>)</option>
						<?php endforeach; ?>
					</select>
				</label>
				<label class="fld">
					<span>Inside</span>
					<select class="inp<?= e($err('parent_id')) ?>" name="parent_id">
						<option value="">Nothing</option>
						<?php foreach ($parents as $p): ?>
							<option value="<?= e($p->id) ?>" <?= (old('parent_id', $facility->parent_id) == $p->id) ? 'selected' : '' ?>><?= e($p->name) ?> (<?= e($p->location) ?>)</option>
						<?php endforeach; ?>
					</select>
					<?php if ($errors->has('parent_id')): $message = $errors->first('parent_id'); ?>
						<span class="err"><?= e($message) ?></span>
					<?php else: ?>
						<small>Booking either one blocks the other.</small>
					<?php endif; ?>
				</label>
				<label class="fld">
					<span>Capacity</span>
					<input class="inp" type="number" name="capacity" min="1" value="<?= e(old('capacity', $facility->capacity)) ?>">
				</label>
				<label class="fld">
					<span>Status</span>
					<select class="inp" name="status">
						<?php foreach (['available' => 'Available', 'under_maintenance' => 'Under maintenance', 'inactive' => 'Retired'] as $k => $l): ?>
							<option value="<?= e($k) ?>" <?= (old('status', $facility->status) === $k) ? 'selected' : '' ?>><?= e($l) ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>
			<?= image_field('Photo', $facility->imageUrl(), 'Students see it on the campus map and the booking page. JPG, PNG or WebP, up to 4 MB.') ?>
		</div>
	</section>
	<section class="flex-320 min-w-0 maxw-420 overflow-hidden panel">
		<div class="panel-head">
			<h2>Booking rules</h2>
		</div>
		<div class="panel-body">
			<label class="fld">
				<span>Who can book</span>
				<select class="inp" name="bookable_by">
					<?php foreach (['student' => 'Students', 'club' => 'Clubs, with approval', 'both' => 'Students and clubs'] as $k => $l): ?>
						<option value="<?= e($k) ?>" <?= (old('bookable_by', $facility->bookable_by) === $k) ? 'selected' : '' ?>><?= e($l) ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<div class="grid2">
				<label class="fld">
					<span>Opens</span>
					<input class="inp" type="time" name="open_time" value="<?= e(old('open_time', substr($facility->open_time, 0, 5))) ?>">
				</label>
				<label class="fld">
					<span>Closes</span>
					<input class="inp<?= e($err('close_time')) ?>" type="time" name="close_time" value="<?= e(old('close_time', substr($facility->close_time, 0, 5))) ?>">
					<?php if ($errors->has('close_time')): $message = $errors->first('close_time'); ?>
						<span class="err"><?= e($message) ?></span>
					<?php endif; ?>
				</label>
				<label class="fld">
					<span>Longest booking (hours)</span>
					<input class="inp" type="number" name="max_hours_per_booking" min="1" max="12" value="<?= e(old('max_hours_per_booking', $facility->max_hours_per_booking)) ?>">
				</label>
				<label class="fld">
					<span>Days ahead</span>
					<input class="inp" type="number" name="advance_days" min="1" max="60" value="<?= e(old('advance_days', $facility->advance_days)) ?>">
				</label>
			</div>
			<div class="d-flex gap-8 justify-end">
				<a class="btn" href="<?= e(route('facilities.index')) ?>">Cancel</a>
				<button class="btn btn-primary" type="submit">Save facility</button>
			</div>
		</div>
	</section>
</form>
<?php if ($facility->exists): ?>
	<section class="closure-panel overflow-hidden panel">
		<div class="panel-head">
			<h2>Planned closures</h2>
			<?= drawer_button('closure-drawer', 'Plan a closure', 'btn btn-sm btn-primary', 'calendar') ?>
		</div>
		<?php if ($errors->has('closure')): $message = $errors->first('closure'); ?>
			<div class="m-12-16-0 note note-bad">
				<?= icon('alert') ?>
				<span><?= e($message) ?></span>
			</div>
		<?php endif; ?>
		<?php if ($closures->isEmpty()): ?>
			<?= empty_state('No closures planned', 'Plan one for repainting, deep cleaning or repairs. Students cannot book inside it, and it opens again by itself afterwards.', null, 'calendar') ?>
		<?php else: ?>
			<ul class="plain-list">
				<?php foreach ($closures as $c): ?>
					<li class="d-flex gap-12 items-center">
						<span class="flex-1 min-w-0">
							<b class="fw-semibold num"><?= e($c->window()) ?></b>
							<?php if ($c->starts_at->isPast()): ?>
								<span class="badge badge-warn">Closed now</span>
							<?php endif; ?>
							<br><span class="fs-13 muted"><?= e($c->reason) ?></span>
						</span>
						<form method="post" action="<?= e(route('facilities.closures.destroy', [$facility, $c])) ?>" onsubmit="return confirm('Remove this closure? Those hours can be booked again.')"> <?= csrf_field() ?> <button class="btn btn-sm" type="submit">Remove</button> </form>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>
	<?= drawer_start('closure-drawer', 'Plan a closure', 'Bookings and club events inside it are cancelled and their students are told. It does not count as a no-show.') ?>
	<form id="closure-form" class="d-flex flex-column gap-12" method="post" action="<?= e(route('facilities.closures.store', $facility)) ?>">
		<?= csrf_field() ?>
		<div class="grid2">
			<label class="fld">
				<span>From</span>
				<input class="inp" type="date" name="start_date" required min="<?= e(today()->toDateString()) ?>" value="<?= e(old('start_date', today()->addDay()->toDateString())) ?>">
			</label>
			<label class="fld">
				<span>At</span>
				<input class="inp" type="time" name="start_time" required value="<?= e(old('start_time', substr($facility->open_time, 0, 5))) ?>">
			</label>
			<label class="fld">
				<span>Until</span>
				<input class="inp" type="date" name="end_date" required min="<?= e(today()->toDateString()) ?>" value="<?= e(old('end_date', today()->addDay()->toDateString())) ?>">
			</label>
			<label class="fld">
				<span>At</span>
				<input class="inp" type="time" name="end_time" required value="<?= e(old('end_time', substr($facility->close_time, 0, 5))) ?>">
			</label>
		</div>
		<label class="fld">
			<span>What work is planned</span>
			<input class="inp" name="reason" required maxlength="200" placeholder="Floor repainting" value="<?= e(old('reason')) ?>">
		</label>
	</form>
	<?= drawer_foot() ?> <button class="btn btn-primary" type="submit" form="closure-form">Plan closure</button> <?= drawer_end() ?>
<?php endif; ?>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
