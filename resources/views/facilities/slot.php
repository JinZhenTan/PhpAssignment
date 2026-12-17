<?php /*
    Module 4: Facility Booking
    Author: Tan Jin Zhen (Member B)
    Pick a day and time slot to book a facility.
*/ ?>
<?php $pageTitle = 'Book '.$facility->name; ?>
<?php $pageInlineErrors = 'booking'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<?= breadcrumbs(['Campus map' => route('facilities.map', ['venue' => $facility->location]), $facility->venueName() => '#']) ?>
		<h1><?= e('Book '.$facility->name) ?></h1>
		<?php if ('Up to '.$facility->max_hours_per_booking.' hours, up to '.$facility->advance_days.' days ahead, one booking of this type a day.'): ?>
			<p><?= e('Up to '.$facility->max_hours_per_booking.' hours, up to '.$facility->advance_days.' days ahead, one booking of this type a day.') ?></p>
		<?php endif; ?>
	</div>
	<div class="page-actions"><?= cal_link(['show' => ['booking'], 'view' => 'week', 'facility' => $facility->id, 'label' => 'When is it free?']) ?></div>
</div>
<?php if ($errors->has('booking')): $message = $errors->first('booking'); ?>
	<div class="note note-bad">
		<?= icon('alert') ?>
		<span><?= e($message) ?></span>
	</div>
<?php endif; ?>
<?php if ($facility->status !== 'available'): ?>
	<div class="note note-warn">
		<?= icon('alert') ?>
		<span><?= e($facility->name) ?> is <?= e(str_replace('_', ' ', $facility->status)) ?>. It cannot be booked right now.</span>
	</div>
<?php elseif (! $facility->isOpen()): ?>
	<div class="note note-warn">
		<?= icon('alert') ?>
		<span><?= e($facility->parent->name) ?> is closed, so <?= e($facility->name) ?> inside it cannot be booked right now.</span>
	</div>
<?php endif; ?>
<?php if ($closures->isNotEmpty()): ?>
	<?= status_strip($closures->map(fn ($c) => ['Closed for maintenance '.$c->window().'.', $c->reason])->all(), 'warn') ?>
<?php endif; ?>
<form id="watch-form" method="post" action="<?= e(route('facilities.watch', $facility)) ?>">
	<?= csrf_field() ?>
	<input type="hidden" name="date" value="<?= e($date->toDateString()) ?>">
</form>
<div class="row">
	<section class="flex-main min-w-0 overflow-hidden panel">
		<div class="panel-head">
			<h2>Choose a date and time</h2>
		</div>
		<?php if ($facility->image_path): ?>
			<div class="p-16 border-b-light"> <?= image_view($facility->imageUrl(), 'Photo of '.$facility->name, 'img-view img-wide') ?> </div>
		<?php endif; ?>
		<nav class="p-0-8 border-b scroll-x tabs" aria-label="Dates">
			<?php foreach ($days as $d): ?>
				<a class="text-center lh-tight" href="<?= e(route('facilities.slot', [$facility, 'date' => $d->toDateString()])) ?>" <?php if ($d->isSameDay($date)): ?> aria-current="page" <?php endif; ?>><?= e($d->format('D')) ?><br><b><?= e($d->format('j M')) ?></b></a>
			<?php endforeach; ?>
		</nav>
		<form method="get" class="panel-body">
			<input type="hidden" name="date" value="<?= e($date->toDateString()) ?>">
			<div class="d-grid grid-fill-118 gap-8">
				<?php foreach ($hours as $h): ?>
					<?php $free = $h['state'] === 'Free'; $picked = $start && $start->eq($h['time']);
?>
					<label style="border: 1px solid <?= e($picked ? '#1D4ED8' : '#CBD5E1') ?>; border-radius: 6px; padding: 8px 10px; display: flex; gap: 8px; align-items: center; background: <?= e($free ? ($picked ? '#EFF6FF' : '#FFFFFF') : '#F8FAFC') ?>; color: <?= e($free ? '#0F172A' : '#64748B') ?>; cursor: <?= e($free ? 'pointer' : 'default') ?>">
						<input class="accent-brand" type="radio" name="start" value="<?= e($h['time']->format('H:i')) ?>" <?= (! $free) ? 'disabled' : '' ?> <?= ($picked) ? 'checked' : '' ?>>
						<span>
							<b class="fw-semibold"><?= e($h['time']->format('H:i')) ?></b>
							<?php if (! ($free)): ?>
								<br><span class="fs-12"><?= e($h['state']) ?></span>
							<?php endif; ?>
							<?php if ($h['state'] === 'Booked'): ?>
								<?php if (in_array($h['time']->format('H:i'), $watching, true)): ?>
									<br><span class="slot-watch is-on"><?= icon('bell', 12) ?>Waiting</span>
								<?php else: ?>
									<br><button class="slot-watch" type="submit" form="watch-form" name="start" value="<?= e($h['time']->format('H:i')) ?>" title="Get a notification if this slot frees up"><?= icon('bell', 12) ?>Notify me</button>
								<?php endif; ?>
							<?php endif; ?>
						</span>
					</label>
				<?php endforeach; ?>
			</div>
			<div class="d-flex gap-8 items-grid-end">
				<label class="w-160 fld">
					<span>How long</span>
					<select class="inp" name="hours">
						<?php for ($i = 1; $i <= $facility->max_hours_per_booking; $i++): ?>
							<option value="<?= e($i) ?>" <?= (request('hours') == $i) ? 'selected' : '' ?>><?= e($i) ?> hour<?= e($i > 1 ? 's' : '') ?></option>
						<?php endfor; ?>
					</select>
				</label>
				<button class="btn" type="submit">Check this time</button>
			</div>
		</form>
	</section>
	<div class="flex-320 maxw-420 d-flex flex-column gap-16 min-w-0">
		<section class="flex-fit min-w-0 overflow-hidden panel">
			<div class="panel-head">
				<h2>Booking summary</h2>
			</div>
			<div class="panel-body">
				<?php if ($checks): ?>
					<dl class="m-0 d-grid grid-label gap-6-14">
						<dt class="muted">Facility</dt>
						<dd class="m-0"><?= e($facility->name) ?></dd>
						<dt class="muted">Date</dt>
						<dd class="m-0"><?= e($start->format('l, j F')) ?></dd>
						<dt class="muted">Time</dt>
						<dd class="m-0"><?= e($start->format('H:i')) ?> to <?= e($end->format('H:i')) ?></dd>
					</dl>
					<ul class="list-none m-0 p-0 d-flex flex-column gap-6">
						<?php foreach ($checks as $label => $ok): ?>
							<li style="display: flex; gap: 8px; color: <?= e($ok ? '#166534' : '#991B1B') ?>"><?= icon($ok ? 'check' : 'x') ?><?= e($label) ?></li>
						<?php endforeach; ?>
					</ul>
					<?php if (! in_array(false, $checks, true)): ?>
						<form method="post" action="<?= e(route('facilities.book', $facility)) ?>">
							<?= csrf_field() ?>
							<input type="hidden" name="date" value="<?= e($start->toDateString()) ?>">
							<input type="hidden" name="start" value="<?= e($start->format('H:i')) ?>">
							<input type="hidden" name="hours" value="<?= e($start->diffInHours($end)) ?>">
							<button class="w-full justify-center h-36 btn btn-primary" type="submit">Confirm booking</button>
						</form>
						<span class="fs-13 muted">You will get a QR pass to show at the counter.</span>
					<?php endif; ?>
				<?php else: ?>
					<span class="muted">Pick a free start time and how long, then check it.</span>
				<?php endif; ?>
			</div>
		</section>
		<?php if ($equipment !== null): ?>
			<section class="flex-fit min-w-0 overflow-hidden panel">
				<div class="panel-head">
					<h2>Borrow equipment</h2>
				</div>
				<?php if ($equipment === false): ?>
					<?= empty_state('Equipment list unavailable', 'The equipment service is not answering right now. Booking still works.', null, 'alert') ?>
				<?php else: ?>
					<?php foreach ($equipment as $e): ?>
						<div class="p-10-16 border-b-light d-flex justify-between">
							<span><?= e($e['name']) ?></span>
							<span class="muted"><?= e($e['availableQty']) ?> available</span>
						</div>
					<?php endforeach; ?>
				<?php endif; ?>
				<div class="panel-foot"><a href="<?= e(route('loans.create')) ?>">Borrow after booking</a></div>
			</section>
		<?php endif; ?>
	</div>
</div>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
