<?php /*
    Module 6: Event Registration, Attendance and Merit
    Author: Tang Jun Ping (Member C)
    Committee scans event tickets to record attendance.
*/ ?>
<?php $pageTitle = 'Ticket scanner'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<?= breadcrumbs([$club->name => route('committee.members'), 'Ticket scanner' => '#']) ?>
		<h1>Ticket scanner</h1>
		<p>Scan tickets at the door. Each scan records attendance and awards merit.</p>
	</div>
</div>
<?php if ($errors->has('code')): $message = $errors->first('code'); ?>
	<div class="note note-bad">
		<?= icon('alert') ?>
		<span><?= e($message) ?></span>
	</div>
<?php endif; ?>
<?php if ($events->isEmpty()): ?>
	<section class="flex-main min-w-0 overflow-hidden panel"> <?= empty_state('No approved '.$club->name.' event today or tomorrow', 'Tickets can be scanned on the day of an approved event.', null, 'scan') ?> </section>
<?php else: ?>
	<div class="row">
		<section class="flex-main min-w-0 maxw-520 overflow-hidden panel">
			<div class="panel-head">
				<h2><?= e($event->title) ?></h2>
			</div>
			<div class="panel-body">
				<form class="d-flex gap-8 flex-wrap" method="get">
					<select class="w-auto inp" name="event" aria-label="Event" onchange="this.form.submit()">
						<?php foreach ($events as $e): ?>
							<option value="<?= e($e->id) ?>" <?= ($e->id === $event->id) ? 'selected' : '' ?>><?= e($e->title) ?>, <?= e($e->start_datetime->format('D H:i')) ?></option>
						<?php endforeach; ?>
					</select>
					<input class="flex-1 minw-180 inp" name="code" value="<?= e($code) ?>" placeholder="Scan or type the ticket code" autofocus aria-label="Ticket code">
					<button class="btn btn-primary" type="submit"><?= icon('scan') ?>Look up</button>
					<?= partial('partials.camera-scan') ?>
				</form>
				<span class="muted">Scanned <?= e($scanned) ?> of <?= e($registered) ?> so far.</span>
				<?php if ($code !== '' && ! $reg): ?>
					<div class="note note-bad">
						<?= icon('alert') ?>
						<span>This ticket is not for <?= e($event->title) ?>.</span>
					</div>
				<?php elseif ($reg): ?>
					<div class="d-flex gap-12 items-center">
						<span class="w-48 h-48 avatar"><?= e($reg->student->user->initials()) ?></span>
						<span><b class="fw-semibold"><?= e($reg->student->user->name) ?></b><br><span class="muted"><?= e($reg->student->student_no) ?>, <?= e($reg->student->programme) ?> Year <?= e($reg->student->year_of_study) ?></span></span>
						<span class="ms-auto">
							<?php if ($reg->attendance): ?>
								<span class="badge badge-ok">Scanned <?= e($reg->attendance->check_in_time->format('H:i')) ?></span>
							<?php else: ?>
								<?= status_badge($reg->status) ?>
							<?php endif; ?>
						</span>
					</div>
					<?php if (! $reg->attendance && $reg->status === 'registered'): ?>
						<span class="fs-13 muted">Compare the name with the student's ID card before confirming.</span>
						<form method="post" action="<?= e(route('attendance.mark', $reg)) ?>"><?= csrf_field() ?><button class="w-full justify-center h-36 btn btn-primary" type="submit">Mark attended</button></form>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</section>
	</div>
<?php endif; ?>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
