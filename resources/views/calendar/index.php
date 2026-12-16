<?php /*
    Calendar (shared feature).
    Author: Tan Jin Zhen (Member B)
    Month, week and list views of everything dated that the user can see.
*/ ?>
<?php $pageTitle = 'Calendar'; ?>
<?php
    use App\Support\CalendarFeed;
    $q = fn (array $over = []) => route('calendar', array_filter(array_merge(['view' => $view, 'date' => $date->toDateString(), 'show' => $show ?: null, 'facility' => $facilityId], $over), fn ($v) => $v !== null));
    $heading = match ($view) {
        'week'  => $from->format('j M').' to '.$to->format('j M Y'),
        'list'  => $from->format('j M').' to '.$to->format('j M Y'),
        default => $date->format('F Y'),
    };
    $isCancelled = fn ($e) => in_array($e['status'], ['cancelled', 'rejected', 'no_show'], true);
    $statusTone = ['pending' => 'warn', 'waitlisted' => 'warn', 'draft' => 'muted', 'rejected' => 'bad', 'cancelled' => 'muted', 'no_show' => 'bad', 'overdue' => 'bad', 'requested' => 'info', 'collected' => 'info', 'checked_in' => 'info', 'confirmed' => 'ok', 'registered' => 'info', 'completed' => 'muted', 'open' => 'bad', 'in_progress' => 'warn'];
?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<h1>Calendar</h1>
		<?php if ('Everything with a date that concerns you: '.collect($kinds)->map(fn ($k) => strtolower(CalendarFeed::KINDS[$k][0]))->implode(', ').'.'): ?>
			<p><?= e('Everything with a date that concerns you: '.collect($kinds)->map(fn ($k) => strtolower(CalendarFeed::KINDS[$k][0]))->implode(', ').'.') ?></p>
		<?php endif; ?>
	</div>
	<div class="page-actions">
		<nav class="seg" aria-label="Calendar view">
			<a href="<?= e($q(['view' => 'month'])) ?>" <?php if ($view === 'month'): ?> aria-current="page" <?php endif; ?>>Month</a>
			<a href="<?= e($q(['view' => 'week'])) ?>" <?php if ($view === 'week'): ?> aria-current="page" <?php endif; ?>>Week</a>
			<a href="<?= e($q(['view' => 'list'])) ?>" <?php if ($view === 'list'): ?> aria-current="page" <?php endif; ?>>Next 30 days</a>
		</nav>
	</div>
</div>
<section class="panel cal-toolbar-wrap">
	<div class="cal-toolbar">
		<a class="btn btn-sm" href="<?= e($q(['date' => $prev->toDateString()])) ?>" aria-label="Previous"><?= icon('back') ?></a>
		<a class="btn btn-sm" href="<?= e($q(['date' => today()->toDateString()])) ?>">Today</a>
		<a class="btn btn-sm" href="<?= e($q(['date' => $next->toDateString()])) ?>" aria-label="Next"><span class="d-inline-flex rotate-180"><?= icon('back') ?></span></a>
		<h2><?= e($heading) ?></h2>
		<form method="get" action="<?= e(route('calendar')) ?>" class="cal-filters">
			<input type="hidden" name="view" value="<?= e($view) ?>">
			<input type="hidden" name="date" value="<?= e($date->toDateString()) ?>">
			<?php foreach ($kinds as $k): ?>
				<label>
					<input type="checkbox" name="show[]" value="<?= e($k) ?>" <?= (! $show || in_array($k, $show, true)) ? 'checked' : '' ?> onchange="this.form.submit()">
					<span class="swatch" style="background: <?= e(CalendarFeed::KINDS[$k][1]) ?>"></span><?= e(CalendarFeed::KINDS[$k][0]) ?>
				</label>
			<?php endforeach; ?>
			<?php if ($facilities->isNotEmpty()): ?>
				<select class="w-auto inp" name="facility" onchange="this.form.submit()" aria-label="Facility">
					<option value=""><?= e(auth()->user()->role === 'student' ? 'My bookings only' : 'All facilities') ?></option>
					<?php foreach ($facilities as $f): ?>
						<option value="<?= e($f->id) ?>" <?= ($facilityId === $f->id) ? 'selected' : '' ?>><?= e($f->location) ?> <?= e($f->name) ?></option>
					<?php endforeach; ?>
				</select>
			<?php endif; ?>
			<noscript><button class="btn btn-sm" type="submit">Apply</button></noscript>
		</form>
	</div>
	<?php if ($facilityId && auth()->user()->role === 'student'): ?>
		<div class="m-12-16-0 note note-info"><?= icon('help') ?>Showing when this facility is taken. Other people's bookings show as "Booked".</div>
	<?php endif; ?>
</section>
<section class="<?= e($view === 'week' ? 'cal-board' : 'panel overflow-hidden') ?>">
	<?php if ($view === 'month'): ?>
		<div class="cal-grid" role="grid" aria-label="<?= e($heading) ?>">
			<?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d): ?>
				<div class="dow" role="columnheader"><?= e($d) ?></div>
			<?php endforeach; ?>
			<?php for ($day = $from->copy(); $day->lte($to); $day->addDay()): ?>
				<?php $list = $byDay->get($day->toDateString(), collect());
?>
				<div role="gridcell" class="<?= e(css_class(['cal-day', 'out' => $day->month !== $date->month, 'today' => $day->isToday(), 'sel' => $day->isSameDay($date)])) ?>">
					<a class="cal-num" href="<?= e($q(['date' => $day->toDateString()])) ?>" aria-label="<?= e($day->format('l j F')) ?>, <?= e($list->count()) ?> <?= e(Str::plural('item', $list->count())) ?>"><?= e($day->day) ?></a>
					<?php foreach ($list->take(3) as $e): ?>
						<a <?php if ($e['href']): ?> href="<?= e($e['href']) ?>" <?php endif; ?> class="<?= e(css_class(['chip', 'cancel' => $isCancelled($e)])) ?>" style="--c: <?= e($e['color']) ?>" title="<?= e($e['title']) ?>: <?= e($e['sub']) ?>">
							<?php if (! ($e['allDay'])): ?>
								<time><?= e($e['start']->format('H:i')) ?></time>
							<?php endif; ?>
							<span><?= e($e['title']) ?></span>
						</a>
					<?php endforeach; ?>
					<?php if ($list->count() > 3): ?>
						<a class="more" href="<?= e($q(['date' => $day->toDateString()])) ?>"><?= e($list->count() - 3) ?> more</a>
					<?php endif; ?>
				</div>
			<?php endfor; ?>
		</div>
	<?php elseif ($view === 'week'): ?>
		<div class="week-cols">
			<?php for ($day = $from->copy(); $day->lte($to); $day->addDay()): ?>
				<?php $list = $byDay->get($day->toDateString(), collect());
?>
				<div class="<?= e(css_class(['week-col', 'is-today' => $day->isToday()])) ?>">
					<div class="<?= e(css_class(['day-head', 'today' => $day->isToday()])) ?>"><span><?= e($day->format('D j M')) ?></span><span class="muted"><?= e($list->count() ?: '') ?></span></div>
					<div class="items">
						<?php if (count($list)): foreach ($list as $e): ?>
								<a <?php if ($e['href']): ?> href="<?= e($e['href']) ?>" <?php endif; ?> class="<?= e(css_class(['wk-item', 'cancel' => $isCancelled($e)])) ?>" style="--c: <?= e($e['color']) ?>">
									<small><?= e($e['allDay'] ? 'All day' : $e['start']->format('H:i').($e['end'] ? ' to '.$e['end']->format('H:i') : '')) ?></small> <b><?= e($e['title']) ?></b>
									<?php if ($e['status']): ?>
										<span><span class="badge badge-<?= e($statusTone[$e['status']] ?? 'muted') ?>"><?= e(str_replace('_', ' ', ucfirst($e['status']))) ?></span></span>
									<?php endif; ?>
								</a>
						<?php endforeach; else: ?>
							<span class="wk-free">Free</span>
						<?php endif; ?>
					</div>
				</div>
			<?php endfor; ?>
		</div>
	<?php else: ?>
		<?php if (count($byDay)): foreach ($byDay as $day => $list): ?>
				<?php $d = \Carbon\Carbon::parse($day);
?>
				<div class="<?= e(css_class(['day-head', 'today' => $d->isToday()])) ?>"><span><?= e($d->isToday() ? 'Today, ' : ($d->isTomorrow() ? 'Tomorrow, ' : '')) ?><?= e($d->format('l j F')) ?></span><span class="muted"><?= e($list->count()) ?> <?= e(Str::plural('item', $list->count())) ?></span></div>
				<?= partial('calendar._agenda', ['list' => $list] + get_defined_vars()) ?>
		<?php endforeach; else: ?>
			<?= empty_state('Nothing in the next 30 days', 'Bookings, events and loans you have show up here.', null, 'cal') ?>
		<?php endif; ?>
	<?php endif; ?>
</section>
<?php if ($view === 'month'): ?>
	<section class="panel overflow-hidden">
		<div class="panel-head">
			<h2><?= e($date->isToday() ? 'Today, '.$date->format('l j F') : $date->format('l j F Y')) ?></h2>
			<span class="fs-13 muted">Pick a day number above to see it here</span>
		</div>
		<?php if ($dayEntries->isEmpty()): ?>
			<?= empty_state('Nothing on this day.') ?>
		<?php else: ?>
			<?= partial('calendar._agenda', ['list' => $dayEntries] + get_defined_vars()) ?>
		<?php endif; ?>
	</section>
<?php endif; ?>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
