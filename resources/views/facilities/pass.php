<?php /*
    Module 4: Facility Booking
    Author: Tan Jin Zhen (Member B)
    Booking pass with the QR code for check-in.
*/ ?>
<?php $pageTitle = 'Booking pass'; ?>
<?php $pageInlineErrors = 'booking'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<?= breadcrumbs(['My bookings' => route('bookings.mine'), $booking->reference() => '#']) ?>
		<h1>Booking pass</h1>
	</div>
	<div class="page-actions"><?= cal_link(['date' => $booking->start_datetime->toDateString(), 'label' => 'See that day']) ?></div>
</div>
<?php if ($errors->has('booking')): $message = $errors->first('booking'); ?>
	<div class="note note-bad">
		<?= icon('alert') ?>
		<span><?= e($message) ?></span>
	</div>
<?php endif; ?>
<section class="flex-560 min-w-0 maxw-560 overflow-hidden panel">
	<div class="panel-body">
		<div class="d-flex justify-between gap-12 items-start">
			<span><b class="fs-18 fw-semibold"><?= e($booking->facility->name) ?></b><br><span class="muted"><?= e($booking->facility->venueName()) ?>, venue <?= e($booking->facility->location) ?></span></span>
			<?= status_badge($booking->status) ?>
		</div>
		<?php if ($qr): ?>
			<div class="d-grid place-center gap-6 p-8-0">
				<div class="w-220 h-220" role="img" aria-label="QR code for booking <?= e($booking->reference()) ?>"><?= $qr ?></div>
				<span class="fs-13 muted">Show this code at the counter.</span>
			</div>
		<?php endif; ?>
		<dl class="m-0 d-grid grid-label gap-8-16">
			<dt class="muted">Date</dt>
			<dd class="m-0"><?= e($booking->start_datetime->format('D, j M Y')) ?></dd>
			<dt class="muted">Time</dt>
			<dd class="m-0"><?= e($booking->timeRange()) ?></dd>
			<dt class="muted">Booked by</dt>
			<dd class="m-0"><?= e($booking->student?->user->name) ?></dd>
			<dt class="muted">Reference</dt>
			<dd class="m-0"><?= e($booking->reference()) ?></dd>
			<?php foreach ($booking->loans->whereIn('status', ['requested', 'collected']) as $loan): ?>
				<dt class="muted">Equipment</dt>
				<dd class="m-0"><?= e($loan->lines->map(fn ($l) => $l->quantity.' x '.$l->equipment->name)->join(', ')) ?></dd>
			<?php endforeach; ?>
		</dl>
		<?php if ($booking->status === 'confirmed'): ?>
			<div class="note note-info">
				<?= icon('alert') ?>
				<span>Check-in opens at <?= e($opens->format('H:i')) ?> and closes at <?= e($closes->format('H:i')) ?>. If you don't check in by <?= e($closes->format('H:i')) ?>, the slot is released and counted as a no-show.</span>
			</div>
			<form class="self-end" method="post" action="<?= e(route('bookings.cancel', $booking)) ?>" onsubmit="return confirm('Cancel this booking?')"><?= csrf_field() ?><button class="btn" type="submit">Cancel booking</button></form>
		<?php endif; ?>
	</div>
</section>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
