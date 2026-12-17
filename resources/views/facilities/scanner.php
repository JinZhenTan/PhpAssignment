<?php /*
    Module 4: Facility Booking
    Author: Tan Jin Zhen (Member B)
    Facility staff scan booking passes to check students in.
*/ ?>
<?php $pageTitle = 'Check-in scanner'; ?>
<?php $pageInlineErrors = 'booking'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<h1>Check-in scanner</h1>
		<p>Scan the student's pass with the counter scanner, or type the reference (BK-...).</p>
	</div>
</div>
<?php if ($errors->has('booking')): $message = $errors->first('booking'); ?>
	<div class="note note-bad">
		<?= icon('alert') ?>
		<span><?= e($message) ?></span>
	</div>
<?php endif; ?>
<div class="row">
	<section class="flex-main min-w-0 maxw-520 overflow-hidden panel">
		<div class="panel-head">
			<h2>Pass</h2>
		</div>
		<div class="panel-body">
			<form class="d-flex gap-8 flex-wrap" method="get">
				<input class="inp" name="code" value="<?= e($code) ?>" placeholder="Scan or type the code" autofocus aria-label="Pass code">
				<button class="btn btn-primary" type="submit"><?= icon('scan') ?>Look up</button>
				<?= partial('partials.camera-scan') ?>
			</form>
			<?php if ($code !== '' && ! $booking): ?>
				<div class="note note-bad">
					<?= icon('alert') ?>
					<span>No booking matches this code.</span>
				</div>
			<?php elseif ($booking): ?>
				<div class="d-flex gap-12 items-center">
					<span class="w-48 h-48 avatar"><?= e($booking->student?->user->initials()) ?></span>
					<span><b class="fw-semibold"><?= e($booking->student?->user->name) ?></b><br><span class="muted"><?= e($booking->student?->student_no) ?>, <?= e($booking->student?->programme) ?> Year <?= e($booking->student?->year_of_study) ?></span></span>
					<span class="ms-auto"><?= status_badge($booking->status) ?></span>
				</div>
				<dl class="m-0 d-grid grid-label gap-6-14">
					<dt class="muted">Booking</dt>
					<dd class="m-0"><?= e($booking->facility->name) ?></dd>
					<dt class="muted">Time</dt>
					<dd class="m-0"><?= e($booking->start_datetime->format('D j M')) ?>, <?= e($booking->timeRange()) ?></dd>
					<?php foreach ($booking->loans->whereIn('status', ['requested']) as $loan): ?>
						<dt class="muted">Hand over</dt>
						<dd class="m-0"><?= e($loan->lines->map(fn ($l) => $l->quantity.' x '.$l->equipment->name)->join(', ')) ?></dd>
					<?php endforeach; ?>
				</dl>
				<?php if ($booking->can('checkIn')): ?>
					<span class="fs-13 muted">Compare the name with the student's ID card before confirming.</span>
					<form method="post" action="<?= e(route('bookings.checkin', $booking)) ?>"><?= csrf_field() ?><button class="w-full justify-center h-36 btn btn-primary" type="submit">Confirm check-in</button></form>
				<?php endif; ?>
			<?php endif; ?>
		</div>
	</section>
	<section class="flex-360 min-w-0 overflow-hidden panel">
		<div class="panel-head">
			<h2>Today's bookings</h2>
		</div>
		<table class="tbl">
			<thead>
				<tr>
					<th>Time</th>
					<th>Facility</th>
					<th>Student</th>
					<th>Status</th>
				</tr>
			</thead>
			<tbody>
				<?php if (count($today)): foreach ($today as $b): ?>
						<tr>
							<td><?= e($b->timeRange()) ?></td>
							<td><?= e($b->facility->name) ?></td>
							<td><?= e($b->student?->user->name) ?></td>
							<td><?= status_badge($b->status) ?></td>
						</tr>
				<?php endforeach; else: ?>
					<tr>
						<td colspan="4"> <?= empty_state('No bookings today', 'Bookings for today appear here as students make them.', null, 'cal') ?> </td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</section>
</div>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
