<?php /*
    Module 4: Facility Booking
    Author: Tan Jin Zhen (Member B)
    A student's bookings.
*/ ?>
<?php $pageTitle = 'My bookings'; ?>
<?php $pageInlineErrors = 'booking'; ?>
<?php ob_start(); ?>
<?php
    $rules = \App\Support\CampusSettings::class;
    $limit = $rules::rule('noshow_limit');
    $days = $rules::rule('noshow_period_days');
?>
<div class="page-head">
	<div>
		<h1>My bookings</h1>
		<p>Book up to <?= e($rules::rule('booking_advance_days')) ?> days ahead, <?= e($rules::rule('booking_max_hours')) ?> hours at a time, one per facility type per day.</p>
	</div>
	<div class="page-actions">
		<?= cal_link(['show' => ['booking']]) ?>
		<a class="btn btn-primary" href="<?= e(route('facilities.map')) ?>"><?= icon('plus') ?>Book a facility</a>
	</div>
</div>
<?php if ($errors->has('booking')): $message = $errors->first('booking'); ?>
	<div class="note note-bad">
		<?= icon('alert') ?>
		<span><?= e($message) ?></span>
	</div>
<?php endif; ?>
<?php if ($ban && $ban['restricted']): ?>
	<?= status_strip([['Booking is stopped until '.\Carbon\Carbon::parse($ban['endDate'])->format('D j M').'.', ($ban['reason'] ?? 'Booking is restricted').'. Bookings you already hold still stand.']]) ?>
<?php endif; ?>
<div class="border-b tabs">
	<a href="<?= e(route('bookings.mine')) ?>" <?php if ($tab === 'upcoming'): ?> aria-current="page" <?php endif; ?>>Upcoming <span class="badge badge-muted"><?= e($upcomingCount) ?></span></a>
	<a href="<?= e(route('bookings.mine', ['tab' => 'past'])) ?>" <?php if ($tab === 'past'): ?> aria-current="page" <?php endif; ?>>Past</a>
	<a href="<?= e(route('bookings.mine', ['tab' => 'cancelled'])) ?>" <?php if ($tab === 'cancelled'): ?> aria-current="page" <?php endif; ?>>Cancelled</a>
</div>
<div class="row">
	<section class="flex-main min-w-0 overflow-hidden panel">
		<form method="get" class="list-tools" role="search">
			<?= keep_query(['q', 'sort']) ?>
			<label class="search filter-search">
				<?= icon('search') ?>
				<input type="search" name="q" value="<?= e($search) ?>" placeholder="Search by facility" aria-label="Search by facility" maxlength="80">
			</label>
			<?= sort_select($sort) ?>
			<noscript><button class="btn btn-sm" type="submit">Apply</button></noscript>
		</form>
		<div class="scroll-x">
			<table class="tbl stack-sm">
				<thead>
					<tr>
						<?= sort_th($sort, 'facility') ?> <?= sort_th($sort, 'date') ?> <?= sort_th($sort, 'status') ?>
						<th class="text-end"><span class="sr-only">Actions</span></th>
					</tr>
				</thead>
				<tbody>
					<?php if (count($bookings)): foreach ($bookings as $b): ?>
							<tr class="<?= e($b->status === 'no_show' ? 'row-bad' : '') ?>">
								<td><b class="cell-title"><?= e($b->facility->name) ?></b><br><span class="muted"><?= e($b->facility->venueName()) ?>, venue <?= e($b->facility->location) ?>. <?= e($b->reference()) ?></span></td>
								<td><b class="cell-title"><?= e($b->start_datetime->isToday() ? 'Today' : ($b->start_datetime->isTomorrow() ? 'Tomorrow' : $b->start_datetime->format('D j M'))) ?></b><br><span class="muted"><?= e($b->timeRange()) ?></span></td>
								<td><?= status_badge($b->status) ?></td>
								<td class="text-end">
									<?php if ($b->status === 'confirmed'): ?>
										<span class="row-act">
											<a class="btn btn-sm" href="<?= e(route('bookings.pass', $b)) ?>">Show pass</a>
											<?= row_menu([['label' => 'Cancel booking', 'icon' => 'x', 'bad' => true, 'post' => route('bookings.cancel', $b), 'confirm' => 'Cancel this booking?']]) ?>
										</span>
									<?php endif; ?>
								</td>
							</tr>
					<?php endforeach; else: ?>
						<tr>
							<td colspan="4"> <?= $search !== '' ? empty_state('No '.$tab.' bookings match "'.$search.'"', 'Try another facility name.', ['Clear the search', query_url(['q' => null])], 'search') : empty_state('No '.$tab.' bookings', 'Pick a place on the campus map to book it.', ['Book a facility', route('facilities.map')], 'cal') ?> </td>
						</tr>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<div class="panel-foot">
			<span class="muted">Cancel at least <?= e($rules::rule('cancel_before_minutes')) ?> minutes before the start, or check in, or it counts as a no-show.</span>
			<?= e($bookings->links('partials.pager')) ?>
		</div>
	</section>
	<aside class="flex-260 min-w-0 maxw-340 d-flex flex-column gap-16">
		<?php if ($watches->isNotEmpty()): ?>
			<section class="overflow-hidden panel">
				<div class="panel-head">
					<h2>Waiting for a slot</h2>
				</div>
				<ul class="plain-list">
					<?php foreach ($watches as $w): ?>
						<li class="d-flex gap-8 items-center">
							<span class="flex-1 min-w-0"><b class="fw-semibold"><?= e($w->facility->name) ?></b><br><span class="fs-13 muted num"><?= e($w->start_datetime->format('D j M, H:i')) ?></span></span>
							<form method="post" action="<?= e(route('bookings.unwatch', $w)) ?>"><?= csrf_field() ?><button class="btn btn-sm" type="submit">Stop</button></form>
						</li>
					<?php endforeach; ?>
				</ul>
				<p class="m-0 p-10-16 fs-13 muted">You get a notification if one frees up; the first to book it gets it.</p>
			</section>
		<?php endif; ?>
		<section class="<?= e(css_class(['stat' => true, 'stat-warn' => $noShows > 0 && $noShows < $limit, 'stat-bad' => $noShows >= $limit])) ?>"> <span class="stat-label">No-shows, last <?= e($days) ?> days</span> <b class="stat-value"><?= e($noShows) ?> of <?= e($limit) ?></b> <span class="<?= e(css_class(['meter' => true, 'meter-warn' => $noShows > 0 && $noShows < $limit, 'meter-full' => $noShows >= $limit])) ?>" role="img" aria-label="<?= e($noShows) ?> of <?= e($limit) ?> no-shows"><span style="width: <?= e(min(100, round($noShows / max(1, $limit) * 100))) ?>%"></span></span> </section>
		<section class="panel">
			<div class="panel-head">
				<h2>Booking status</h2>
				<?php if (! $ban): ?>
					<span class="badge badge-muted">Unknown</span>
				<?php elseif ($ban['restricted']): ?>
					<span class="badge badge-bad">Banned until <?= e(\Carbon\Carbon::parse($ban['endDate'])->format('j M')) ?></span>
				<?php else: ?>
					<span class="badge badge-ok">Allowed</span>
				<?php endif; ?>
			</div>
			<ul class="rule-list">
				<li>Up to <?= e($rules::rule('booking_max_hours')) ?> hours per booking</li>
				<li>Book up to <?= e($rules::rule('booking_advance_days')) ?> days ahead</li>
				<li>Check in at the room within <?= e($rules::rule('checkin_window_minutes')) ?> minutes of the start</li>
				<li><?= e($limit) ?> no-shows within <?= e($days) ?> days stops new bookings for <?= e($rules::rule('booking_ban_days')) ?> days</li>
			</ul>
		</section>
	</aside>
</div>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
