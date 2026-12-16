<?php /*
    Module 6: Event Registration, Attendance and Merit
    Author: Tang Jun Ping (Member C)
    Event details, registration and the waitlist.
*/ ?>
<?php $pageTitle = $event->title; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<?= breadcrumbs(['Events' => route('events.index'), $event->title => '#']) ?>
		<h1><?= e($event->title) ?></h1>
		<?php if ('Organised by '.$event->club->name): ?>
			<p><?= e('Organised by '.$event->club->name) ?></p>
		<?php endif; ?>
	</div>
	<div class="page-actions">
		<a class="btn" href="<?= e(route('clubs.show', $event->club)) ?>"><?= icon('club') ?>About the club</a>
		<?= cal_link(['date' => $event->start_datetime->toDateString(), 'label' => 'See that day']) ?>
	</div>
</div>
<?php if ($errors->has('event')): $message = $errors->first('event'); ?>
	<div class="note note-bad">
		<?= icon('alert') ?>
		<span><?= e($message) ?></span>
	</div>
<?php endif; ?>
<?php if ($event->status === 'cancelled'): ?>
	<div class="note note-bad">
		<?= icon('alert') ?>
		<span>This event is cancelled. <?= e($event->rejection_reason) ?></span>
	</div>
<?php endif; ?>
<div class="row">
	<section class="flex-main min-w-0 overflow-hidden panel">
		<div class="panel-head">
			<h2>About this event</h2>
		</div>
		<div class="panel-body">
			<?= image_view($event->imageUrl(), 'Poster for '.$event->title, 'img-view img-wide') ?>
			<p class="m-0 pre-line"><?= e($event->description) ?></p>
			<dl class="m-0 d-grid grid-label gap-8-16">
				<dt class="muted">Date</dt>
				<dd class="m-0"><?= e($event->start_datetime->format('l, j F Y')) ?></dd>
				<dt class="muted">Time</dt>
				<dd class="m-0"><?= e($event->start_datetime->format('H:i')) ?> to <?= e($event->end_datetime->format('H:i')) ?></dd>
				<dt class="muted">Venue</dt>
				<dd class="m-0"><?= e($venue['facility']['name'] ?? $event->venueBooking?->facility->name) ?>, <?= e($venue['facility']['venue'] ?? '') ?></dd>
				<dt class="muted">Places</dt>
				<dd class="m-0"><?= e($event->taken) ?> of <?= e($event->quota) ?> taken</dd>
				<dt class="muted">Merit</dt>
				<dd class="m-0"><?= e($event->merit_points) ?> points for attending, scanned at the door</dd>
				<dt class="muted">Contact</dt>
				<dd class="m-0"><?= e($contact ?? 'The club committee') ?>, president</dd>
			</dl>
		</div>
	</section>
	<section class="flex-300 min-w-0 maxw-380 overflow-hidden panel">
		<div class="panel-head">
			<h2>Registration</h2>
		</div>
		<div class="panel-body">
			<?php if ($mine && $mine->status !== 'cancelled'): ?>
				<span>You are <b class="fw-semibold"><?= e($mine->status) ?></b>.</span>
				<a class="justify-center btn btn-primary" href="<?= e(route('events.ticket', $mine)) ?>">Show my ticket</a>
			<?php elseif ($blocker): ?>
				<div class="note note-warn">
					<?= icon('alert') ?>
					<span><?= e($blocker) ?></span>
				</div>
			<?php else: ?>
				<span><?= e(max(0, $event->quota - $event->taken)) ?> places left. Registration closes when the event starts.</span>
				<form method="post" action="<?= e(route('events.register', $event)) ?>"><?= csrf_field() ?><button class="w-full justify-center h-36 btn btn-primary" type="submit"><?= e($event->taken >= $event->quota ? 'Join the waitlist' : 'Register') ?></button></form>
				<span class="fs-13 muted">You get a ticket with a QR code. Merit is only given if your ticket is scanned at the event.</span>
			<?php endif; ?>
		</div>
	</section>
</div>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
