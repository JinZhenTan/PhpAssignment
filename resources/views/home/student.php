<?php /*
    Overview pages (shared by all members).
    Author: Ng Shao Kang (Member A)
    Student overview: one strip for anything urgent, today's timeline, four summary cards,
    the coming-up list and events to join.
*/ ?>
<?php $pageTitle = 'Overview'; ?>
<?php ob_start(); ?>
<?php
	$day = fn ($d) => $d->isToday() ? 'Today' : ($d->isTomorrow() ? 'Tomorrow' : $d->format('D j M'));
	$overdue = $due && $due->status === 'overdue';
	$plural = fn ($n, $word) => $n.' '.\Illuminate\Support\Str::plural($word, $n);
	// Everything urgent goes in one strip, so the same warning is not repeated in cards and rows.
	$urgent = [];
	if ($overdue) {
		$urgent[] = ['LN-'.$due->id.' is overdue.', 'Return '.$plural($dueItems, 'item').' to the equipment counter. They were due '.$due->due_at->format('D j M, H:i').'.'];
	}
	foreach ($bans as $b) {
		$urgent[] = [($b->type === 'booking_ban' ? 'Booking' : 'Borrowing').' is stopped until '.$b->end_date?->format('j M').'.', $b->reason];
	}
	$today = $upcoming->filter(fn ($r) => $r['at']->isToday())->values();
	$railFrom = 8;
	$railTo = 22;
	$railPos = fn ($at) => max(0, min(100, (($at->hour + $at->minute / 60) - $railFrom) / ($railTo - $railFrom) * 100));
?>
<?php if ($urgent): ?>
	<?= status_strip($urgent, 'bad', $overdue ? ['See loan', route('loans.mine')] : null) ?>
<?php endif; ?>
<?php if ($pendingRequests): ?>
	<?= status_strip([[$plural($pendingRequests, 'student').' asked to join '.$committee->club->name.'.', 'The president or secretary decides.']], 'info', ['Review requests', route('committee.requests')]) ?>
<?php endif; ?>
<?php include view_file('home._greeting'); ?>
<section class="panel day-panel" aria-label="Today">
	<div class="day-head">
		<h2>Today</h2>
		<?php $nextToday = $today->first(fn ($r) => $r['at']->isFuture()); ?>
		<?php if ($nextToday): ?>
			<p>Next: <b><?= e($nextToday['what']) ?></b> in <b class="num"><?= e(now()->diffForHumans($nextToday['at'], ['syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE, 'parts' => 1])) ?></b></p>
		<?php else: ?>
			<p><?= e($today->isEmpty() ? 'Nothing booked for today.' : 'Nothing else today.') ?></p>
		<?php endif; ?>
	</div>
	<div class="day-rail">
		<?php for ($h = $railFrom; $h <= $railTo; $h += 2): ?>
			<span class="day-hour" style="left: <?= e(($h - $railFrom) / ($railTo - $railFrom) * 100) ?>%"></span>
		<?php endfor; ?>
		<?php foreach ($today as $i => $r): ?>
			<a class="<?= e(css_class(['day-item' => true, 'is-bad' => $r['status'] === 'overdue', 'is-loan' => $r['kind'] === 'loans', 'is-low' => $i % 2 === 1, 'is-end' => $railPos($r['at']) > 60])) ?>" href="<?= e($r['href']) ?>" style="left: <?= e($railPos($r['at'])) ?>%"> <?= icon($r['kind'] === 'loans' ? 'box' : ($r['kind'] === 'events' ? 'event' : 'cal'), 14) ?> <span><?= e($r['what']) ?></span> <span class="num"><?= e($r['at']->format('H:i')) ?></span> </a>
		<?php endforeach; ?>
		<?php if (now()->hour >= $railFrom && now()->hour < $railTo): ?>
			<span class="day-now" style="left: <?= e($railPos(now())) ?>%" aria-hidden="true"></span>
		<?php endif; ?>
	</div>
	<div class="day-scale num" aria-hidden="true">
		<?php for ($h = $railFrom; $h <= $railTo; $h += 2): ?>
			<span><?= e(sprintf('%02d:00', $h)) ?></span>
		<?php endfor; ?>
	</div>
</section>
<section class="stats" aria-label="Summary">
	<div class="stat">
		<div class="stat-top">
			<span class="ico ico-brand"><?= icon('cal') ?></span>
			<span class="stat-label">Next booking</span>
		</div>
		<?php if ($next): ?>
			<b class="stat-value"><?= e($day($next->start_datetime)) ?>, <?= e($next->start_datetime->format('H:i')) ?></b>
			<span class="stat-sub"><?= e($next->facility->name) ?>. <a href="<?= e(route('bookings.pass', $next)) ?>">View pass</a></span>
		<?php else: ?>
			<b class="stat-value">None booked</b>
			<span class="stat-sub"><a href="<?= e(route('facilities.map')) ?>">Book a facility</a></span>
		<?php endif; ?>
	</div>
	<div class="stat">
		<div class="stat-top">
			<span class="<?= e(css_class(['ico' => true, 'ico-bad' => $overdue, 'ico-warn' => $due && ! $overdue && $due->due_at->isToday()])) ?>"><?= icon('box') ?></span>
			<span class="stat-label"><?= e($due && ! $overdue && $due->due_at->isToday() ? 'Due back today' : 'Equipment out') ?></span>
		</div>
		<?php if ($due): ?>
			<b class="stat-value"><?= e($plural($dueItems, 'item')) ?></b>
			<span class="stat-sub"><?= e($due->status === 'requested' ? 'Collect at the equipment counter' : ($overdue ? 'Overdue, see above' : 'Return by '.$due->due_at->format($due->due_at->isToday() ? 'H:i' : 'D j M, H:i'))) ?></span>
		<?php else: ?>
			<b class="stat-value">Nothing out</b>
			<span class="stat-sub"><a href="<?= e(route('loans.create')) ?>">Borrow equipment</a></span>
		<?php endif; ?>
	</div>
	<div class="stat">
		<div class="stat-top">
			<span class="<?= e(css_class(['ico' => true, 'ico-warn' => $noShows > 0 && $noShows < $noShowLimit, 'ico-bad' => $noShows >= $noShowLimit, 'ico-ok' => $noShows === 0])) ?>"><?= icon('clock') ?></span>
			<span class="stat-label">No-shows, last 30 days</span>
		</div>
		<b class="stat-value"><?= e($noShows) ?> of <?= e($noShowLimit) ?></b>
		<span class="stat-sub"><?= e($noShows >= $noShowLimit ? 'Booking is stopped for now' : ($noShows ? 'Cancel early if you cannot come' : 'Keep it that way')) ?></span>
	</div>
	<div class="stat">
		<div class="stat-top">
			<span class="ico ico-ok"><?= icon('award') ?></span>
			<span class="stat-label">Merit this semester</span>
		</div>
		<?php if ($merit === null): ?>
			<b class="stat-value">Unavailable</b>
			<span class="stat-sub">The merit service is not answering. <a href="<?= e(route('merit.mine')) ?>">Record</a></span>
		<?php else: ?>
			<b class="stat-value"><?= e($plural($merit, 'point')) ?></b>
			<span class="stat-sub">From <?= e($plural($meritEvents, 'event')) ?>. <a href="<?= e(route('merit.mine')) ?>">Record</a></span>
		<?php endif; ?>
	</div>
</section>
<section class="panel overflow-hidden">
	<div class="panel-head">
		<h2>Coming up</h2>
		<a href="<?= e(route('calendar', ['view' => 'week'])) ?>">Open calendar</a>
	</div>
	<div class="list-tools"> <?= filter_pills('show', ['' => 'Everything', 'bookings' => 'Bookings', 'events' => 'Events', 'loans' => 'Equipment'], request('show'), 'Show') ?> </div>
	<?php if ($upcoming->isEmpty()): ?>
		<?= empty_state(request('show') ? 'Nothing of this kind coming up' : 'Nothing coming up', 'Book a facility or register for an event and it shows here.', request('show') ? ['Show everything', query_url(['show' => null])] : ['Book a facility', route('facilities.map')]) ?>
	<?php else: ?>
		<div class="scroll-x">
			<table class="tbl stack-sm">
				<thead>
					<tr>
						<th>When</th>
						<th>What</th>
						<th>Where</th>
						<th>Status</th>
						<th class="text-end"><span class="sr-only">Action</span></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($upcoming as $r): ?>
						<tr>
							<td class="text-nowrap"><b class="cell-title"><?= e($day($r['at'])) ?></b><br><span class="muted num"><?= e($r['sub']) ?></span></td>
							<td class="cell-title"><?= e($r['what']) ?></td>
							<td class="muted"><?= e($r['where']) ?></td>
							<td>
								<?php if ($r['dueToday']): ?>
									<span class="badge badge-warn">Due today</span>
								<?php else: ?>
									<?= status_badge($r['status']) ?>
								<?php endif; ?>
							</td>
							<td class="text-end"><a class="btn btn-sm" href="<?= e($r['href']) ?>"><?= e($r['link']) ?></a></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>
<section class="d-flex flex-column gap-14">
	<div class="section-head">
		<h2>Events you can join</h2>
		<a href="<?= e(route('events.index')) ?>">All events</a>
	</div>
	<?php if ($openEvents->isEmpty()): ?>
		<section class="panel"> <?= empty_state('No events are open right now', 'New ones appear here once a club\'s proposal is approved.', null, 'event') ?> </section>
	<?php else: ?>
		<div class="event-cards">
			<?php foreach ($openEvents as $e): ?>
				<?php $r = $mine->get($e->id); ?>
				<?php include view_file('events._card'); ?>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</section>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
