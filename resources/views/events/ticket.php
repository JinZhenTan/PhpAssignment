<?php /*
    Module 6: Event Registration, Attendance and Merit
    Author: Tang Jun Ping (Member C)
    A student's event ticket with its QR code.
*/ ?>
<?php $pageTitle = 'Event ticket'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<?= breadcrumbs(['Events' => route('events.index'), $reg->event->title => route('events.show', $reg->event)]) ?>
		<h1>Event ticket</h1>
	</div>
	<div class="page-actions"><?= cal_link(['date' => $reg->event->start_datetime->toDateString(), 'label' => 'See that day']) ?></div>
</div>
<?php if ($errors->has('event')): $message = $errors->first('event'); ?>
	<div class="note note-bad">
		<?= icon('alert') ?>
		<span><?= e($message) ?></span>
	</div>
<?php endif; ?>
<section class="flex-560 min-w-0 maxw-560 overflow-hidden panel">
	<div class="panel-body">
		<div class="d-flex justify-between gap-12 items-start">
			<span><b class="fs-18 fw-semibold"><?= e($reg->event->title) ?></b><br><span class="muted"><?= e($reg->event->club->name) ?>, <?= e($reg->event->venueBooking?->facility->name) ?></span></span>
			<?php if ($reg->attendance): ?>
				<span class="badge badge-ok">Attended</span>
			<?php else: ?>
				<?= status_badge($reg->status) ?>
			<?php endif; ?>
		</div>
		<?php if ($qr): ?>
			<div class="d-grid place-center gap-6 p-8-0">
				<div class="w-220 h-220" role="img" aria-label="QR code for ticket EV-<?= e($reg->event_id) ?>-<?= e($reg->id) ?>"><?= $qr ?></div>
				<span class="fs-13 muted">Show this code at the door.</span>
			</div>
		<?php elseif ($reg->status === 'waitlisted'): ?>
			<div class="note note-info">
				<?= icon('alert') ?>
				<span>You are on the waitlist. If someone cancels, you move up automatically and your ticket appears here.</span>
			</div>
		<?php endif; ?>
		<dl class="m-0 d-grid grid-label gap-8-16">
			<dt class="muted">Date</dt>
			<dd class="m-0"><?= e($reg->event->start_datetime->format('D, j M Y')) ?></dd>
			<dt class="muted">Time</dt>
			<dd class="m-0"><?= e($reg->event->start_datetime->format('H:i')) ?> to <?= e($reg->event->end_datetime->format('H:i')) ?></dd>
			<dt class="muted">Attendee</dt>
			<dd class="m-0"><?= e($reg->student->user->name) ?></dd>
			<dt class="muted">Reference</dt>
			<dd class="m-0">EV-<?= e($reg->event_id) ?>-<?= e($reg->id) ?></dd>
			<dt class="muted">Merit</dt>
			<dd class="m-0"><?= e($reg->attendance?->meritRecord ? $reg->attendance->meritRecord->points.' points awarded' : $reg->event->merit_points.' points when your ticket is scanned') ?></dd>
		</dl>
		<?php if (in_array($reg->status, ['registered', 'waitlisted']) && ! $reg->attendance && $reg->event->start_datetime->isFuture()): ?>
			<form class="self-end" method="post" action="<?= e(route('events.cancel', $reg)) ?>" onsubmit="return confirm('Cancel your registration?')"><?= csrf_field() ?><button class="btn" type="submit">Cancel registration</button></form>
		<?php endif; ?>
	</div>
</section>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
